<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StudentTransaction;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\StudentTransactionService;

class SchoolFeesTransactionController extends Controller
{
    public function __construct(protected StudentTransactionService $transactionService, protected PaymentService $paymentService) {}
    public function index(?StudentTransaction $studenttransaction)
    {
        if (!$studenttransaction || !$studenttransaction->RRR) {
            return redirect()->route('student.school-fees-invoice')
                ->with('error', 'This invoice has no Remita reference yet. The system will check the existing request; do not create another payment request.');
        }

        if (in_array($studenttransaction->status, [
            \App\Enums\TransactionStatus::APPROVED->value,
            \App\Enums\TransactionStatus::ACTIVATED->value,
        ], true)) {
            return redirect()->route('student.dashboard')
                ->with('info', 'This invoice is already paid or activated and cannot be paid again.');
        }

        $valuesToHash  = config('remita.settings.merchantid') . $studenttransaction->RRR . config('remita.settings.apikey');
        $studenttransaction['apiHash'] = hash('sha512', $valuesToHash);


        return view('payment.payment-slip')->with(json_decode($studenttransaction, true));
    }
    public function generateInvoice(Request $request)
    {

        $data = $request->only(['userId','transactionId', 'amount', 'description', 'payerName', 'payerPhone', 'payerEmail', 'student_level_id']);
        $data['userId'] = auth()->id();
        $data['amount'] = number_format((float) ($data['amount'] ?? 0), 2, '.', '');

        $academicSession = app(\App\Services\AcademicSessionService::class)
            ->getAcademicSession(auth()->user());
        $existingPending = $this->findOpenSchoolFeesInvoice(
            $data['userId'],
            $data['description'] ?? '',
            $academicSession,
        );

        if ($existingPending) {
            if (empty($existingPending->RRR)) {
                return redirect()->back()->with('info', 'Your previous invoice request is being checked with Remita. Do not start another payment request.');
            }

            return to_route('student.payment', ['studenttransaction' => $existingPending->id])
                ->with('info', 'Use your existing unpaid school fees invoice to continue.');
        }

        $existing = StudentTransaction::where('user_id', $data['userId'])
            ->where('transaction_id', $data['transactionId'] ?? '')
            ->first();

        if ($existing) {
            if (empty($existing->RRR)) {
                return redirect()->back()->with('error', 'A previous request for this invoice has no RRR yet. The system is checking it with Remita; do not create another payment request.');
            }

            return to_route('student.payment', ['studenttransaction' => $existing->id])
                ->with('info', 'This invoice already exists. Use the existing RRR to complete payment.');
        }

        $lockKey = implode(':', [
            'school-fees-invoice',
            $data['userId'],
            sha1((string) ($data['description'] ?? '')),
            sha1((string) $academicSession),
        ]);
        $lock = Cache::lock($lockKey, 60);

        if (!$lock->get()) {
            return redirect()->back()->with('info', 'This invoice request is already being processed. Please wait and check your payments.');
        }


        $valuesToHash = config('remita.settings.merchantid') . config('remita.settings.serviceid') .
            $data['transactionId'] . $data['amount'] . config('remita.settings.apikey');
        $data['apiHash'] = hash('sha512', $valuesToHash);


        try {
            $existing = $this->findOpenSchoolFeesInvoice(
                $data['userId'],
                $data['description'] ?? '',
                $academicSession,
            );

            if ($existing) {
                if (empty($existing->RRR)) {
                    return redirect()->back()->with('error', 'A previous request for this invoice has no RRR yet. The system is checking it with Remita; do not create another payment request.');
                }

                return to_route('student.payment', ['studenttransaction' => $existing->id])
                    ->with('info', 'This invoice already exists. Use the existing RRR to complete payment.');
            }

            $invoiceAttempt = $this->transactionService->beginInvoiceAttempt($data);

             $customFields = $this->paymentService->getSchoolFeesCustomFields($data['userId']);
             $response = $this->paymentService->generateInvoice($data, $customFields);
            //  $response = $this->paymentService->generateInvoice($data);


            $data['RRR'] = $response->RRR ?? null;
            $data['statuscode'] = $response->statuscode ?? null;
            $data['status'] = $response->status ?? null;

            if (empty($data['RRR'])) {
                Log::warning('Remita school fees response did not contain an RRR.', [
                    'transaction_id' => $data['transactionId'] ?? null,
                    'user_id' => $data['userId'] ?? null,
                    'status' => $data['status'] ?? null,
                    'statuscode' => $data['statuscode'] ?? null,
                ]);

                return redirect()->back()->with('error', 'Remita has not returned the reference yet. The system saved this request and will check Remita automatically. Do not start another payment request.');
            }

            $studenttransaction = $this->transactionService->attachGeneratedRrr($invoiceAttempt, $data);

            if (!$studenttransaction || !$studenttransaction->id) {
                return redirect()->back()->with('error', 'Failed to record transaction.');
            }

            return to_route('student.payment', ['studenttransaction' => $studenttransaction->id])->with('success', 'Remita Generated ' . ($response->status ?? ''));
        } catch (\Exception $ex) {
            Log::error('School fees invoice generation failed.', [
                'transaction_id' => $data['transactionId'] ?? null,
                'user_id' => $data['userId'] ?? null,
                'exception' => $ex->getMessage(),
            ]);
            return redirect()->back()->with('error', 'The school fees invoice could not be confirmed. Contact CIT before retrying to avoid a duplicate payment request.');
        } finally {
            $lock->release();
        }
    }
    public function checkTransactionStatus($rrr = null)
    {
        $rrr = $rrr ?? request()->query('RRR') ?? request()->query('rrr');

        if (!$rrr) {
            $user = auth()->user();
            $academicSession = app(\App\Services\AcademicSessionService::class)->getAcademicSession($user);
            $unresolvedInvoice = StudentTransaction::query()
                ->where('user_id', $user->id)
                ->where('resource', config('remita.schoolfees.description'))
                ->where('acad_session', $academicSession)
                ->where(function ($query) {
                    $query->whereNull('RRR')->orWhere('RRR', '');
                })
                ->latest()
                ->first();

            if ($unresolvedInvoice) {
                return to_route('student.school-fees-invoice')
                    ->with('info', 'Checking the existing invoice with Remita. A new payment request is blocked until this is resolved.');
            }

            return redirect()->back()->with('error', 'Invalid Transaction Reference');
        }

        try {

            $studentTransaction = StudentTransaction::where('RRR', $rrr)->first();

            if (!$studentTransaction || !$studentTransaction->id) {
                return redirect()->back()->with('error', 'Transaction not found.');
            }


            $response = $this->transactionService->getTransactionStatus($rrr);


            $isPostgraduate = $studentTransaction->load('user')->user->isPostgraduate();
            $service = $isPostgraduate ? $this->transactionService : $this->paymentService;

            if (in_array($response->status, [\App\Enums\TransactionStatus::APPROVED->value, \App\Enums\TransactionStatus::ACTIVATED->value])) {
                if (isset($response->amount) && $response->amount >= $studentTransaction->amount) {
                    $service->updateTransactionStatus(\App\Enums\TransactionStatus::APPROVED->value, $response->rrr);
                    return to_route('student.payment', ['studenttransaction' => $studentTransaction->id])->with('success', 'Payment successful!');
                } else {
                    $service->updateTransactionStatus('PARTIAL_PAYMENT', $response->rrr);
                    Log::alert("Underpayment detected for RRR: {$rrr}. Expected: {$studentTransaction->amount}, Paid: " . ($response->amount ?? 0));
                    return to_route('student.payment', ['studenttransaction' => $studentTransaction->id])->with('error', 'Incomplete payment amount detected.');
                }
            }

            $service->updateTransactionStatus($response->status, $response->rrr);


            return to_route('student.payment', ['studenttransaction' => $studentTransaction->id])
                ->with('info', $response->message ?? 'Transaction pending or failed.');
        } catch (\Exception $ex) {
            Log::alert($ex->getMessage());
            return redirect()->back()->with('error', 'Something went wrong: Try again later');
        }
    }

    private function findOpenSchoolFeesInvoice(string $userId, string $resource, string $academicSession): ?StudentTransaction
    {
        return StudentTransaction::query()
            ->where('user_id', $userId)
            ->where('resource', $resource)
            ->where('acad_session', $academicSession)
            ->where(function ($query) {
                $query->whereNull('RRR')
                    ->orWhere('RRR', '')
                    ->orWhereNull('status')
                    ->orWhereNotIn('status', [
                        \App\Enums\TransactionStatus::APPROVED->value,
                        \App\Enums\TransactionStatus::ACTIVATED->value,
                    ]);
            })
            ->latest()
            ->first();
    }
}
