<?php

namespace App\Http\Livewire\Transactions;

use App\Enums\TransactionStatus;

use App\Models\StudentTransaction;
use App\Services\StudentTransactionService;
use App\Services\PaymentService;
use Livewire\Component;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;


use App\Services\AcademicSessionService;

class SchoolFeesInvoice extends Component
{
    public $transactionId;
    public $amount = 0;
    public $description;
    public $serviceid;
    protected $transactionService;
    public $student;
    public $selectedInstallment;
    public $nextLevel;
    public $message;
    public $totalLevelAmount = 0;
    public $totalPaid = 0;
    public $remainingBalance = 0;
    public bool $invoiceBlocked = false;
    public ?int $unresolvedTransactionId = null;

    public function mount(): void
    {
        $this->transactionService = new StudentTransactionService();

        $existingInvoice = StudentTransaction::where('user_id', auth()->id())
            ->where('resource', config('remita.schoolfees.description'))
            ->where('acad_session', app(AcademicSessionService::class)->getAcademicSession(auth()->user()))
            ->where(function ($query) {
                $query->whereNull('RRR')
                    ->orWhere('RRR', '')
                    ->orWhereNull('status')
                    ->orWhereNotIn('status', [
                        TransactionStatus::APPROVED->value,
                        TransactionStatus::ACTIVATED->value,
                    ]);
            })
            ->latest()
            ->first();

        if ($existingInvoice && $existingInvoice->id) {
            if (empty($existingInvoice->RRR)) {
                $this->invoiceBlocked = true;
                $this->unresolvedTransactionId = $existingInvoice->id;
                $this->reconcileExistingInvoice();
                return;
            }

            to_route('student.payment', ['studenttransaction' => $existingInvoice->id])->with('success', $existingInvoice->status);
            return;
        }

        $user = auth()->user()->loadMissing(['academicDetail', 'proposedCourse']);
        $student = $user->academicDetail;
        $departmentId = $student?->department_id ?? $user->proposedCourse?->department_id;

        $departmentFees = $departmentId ? config('schoolfees.' . $departmentId) : null;
        if (!$departmentId || !is_array($departmentFees) || $departmentFees === []) {
            $this->invoiceBlocked = true;
            $this->message = 'Your department or school-fee schedule is not available. Contact CIT to complete your academic record before requesting payment.';
            return;
        }

        $this->student = $student;
        $this->nextLevel = $this->transactionService->getLevelToPay($departmentId);

        $configuredFee = $this->transactionService->getSchoolFees($departmentId, $this->nextLevel);
        if ($configuredFee === null || (float) $configuredFee <= 0) {
            $this->invoiceBlocked = true;
            $this->message = 'No school-fee amount is configured for your department and level. Contact CIT to configure the fee before requesting an invoice.';
            return;
        }

        $this->totalLevelAmount = (float) $configuredFee;
        $this->totalPaid = (float) StudentTransaction::where([
            'user_id' => auth()->id(),
            'student_levels_id' => $this->nextLevel,
            'status' => TransactionStatus::APPROVED->value
        ])->sum('amount');
        $this->remainingBalance = max(0, $this->totalLevelAmount - $this->totalPaid);
    }

    public function reconcileExistingInvoice(): void
    {
        if (!$this->unresolvedTransactionId) {
            return;
        }

        $transactionService = app(StudentTransactionService::class);

        $transaction = StudentTransaction::query()
            ->whereKey($this->unresolvedTransactionId)
            ->where('user_id', auth()->id())
            ->where('resource', config('remita.schoolfees.description'))
            ->first();

        if (!$transaction) {
            $this->invoiceBlocked = false;
            $this->unresolvedTransactionId = null;
            return;
        }

        if ($transaction->RRR) {
            $this->redirectRoute('student.payment', ['studenttransaction' => $transaction->id], navigate: true);
            return;
        }

        try {
            $response = $transactionService->getTransactionStatusByOrderId($transaction->transaction_id);
        } catch (\Throwable $exception) {
            Log::warning('Remita order lookup failed while reconciling a school fees invoice.', [
                'transaction_id' => $transaction->transaction_id,
                'user_id' => $transaction->user_id,
                'exception' => $exception->getMessage(),
            ]);
            $this->message = 'We could not reach Remita to confirm the previous request. Retry the status check; no new invoice will be created.';
            return;
        }

        $rrr = $response->RRR ?? $response->rrr ?? null;

        if (empty($rrr)) {
            if ($this->isDefinitiveOrderNotFound($response)) {
                if ($transaction->status === 'RRR_RETRY_SENT') {
                    $this->message = 'Remita confirmed the old request was not found, and the system has already retried it once using the same order ID. The replacement is still being checked; no further request will be sent automatically.';
                    return;
                }

                $this->retryRrrGenerationUsingExistingOrder($transaction);
                return;
            }

            $this->message = 'Remita has not returned a reference for the previous request yet.';
            return;
        }

        $resolvedOrderId = (string) ($response->orderId ?? $response->orderID ?? '');
        if ($resolvedOrderId !== (string) $transaction->transaction_id) {
            Log::warning('Remita order lookup did not confirm the requested order ID.', [
                'transaction_id' => $transaction->transaction_id,
                'user_id' => $transaction->user_id,
            ]);
            $this->message = 'Remita returned a reference that could not be matched safely to this invoice. The payment remains blocked to prevent a duplicate charge.';
            return;
        }

        if (isset($response->amount) && (float) $response->amount !== (float) $transaction->amount) {
            Log::warning('Remita order lookup amount did not match the saved school fees invoice.', [
                'transaction_id' => $transaction->transaction_id,
                'user_id' => $transaction->user_id,
            ]);
            $this->message = 'Remita found a request, but its amount does not match this invoice. The payment remains blocked for review.';
            return;
        }

        $rrrInUse = StudentTransaction::query()
            ->where('RRR', $rrr)
            ->where('id', '!=', $transaction->id)
            ->exists();

        if ($rrrInUse) {
            Log::error('Remita returned an RRR already linked to another school fees transaction.', [
                'transaction_id' => $transaction->transaction_id,
                'user_id' => $transaction->user_id,
            ]);
            $this->message = 'Remita found a reference that is already linked to another payment. The invoice is blocked for review to prevent a duplicate charge.';
            return;
        }

        $providerStatus = (string) ($response->statuscode ?? $response->status ?? $transaction->status ?? '025');
        $providerAmount = isset($response->amount) ? (float) $response->amount : null;
        $isPaid = in_array($providerStatus, [
            TransactionStatus::APPROVED->value,
            TransactionStatus::ACTIVATED->value,
        ], true) && $providerAmount !== null && $providerAmount >= (float) $transaction->amount;

        $transaction->RRR = (string) $rrr;
        $transaction->status = $isPaid ? TransactionStatus::APPROVED->value : $providerStatus;
        $transaction->save();

        if ($isPaid) {
            $transactionService->updateTransactionStatus(TransactionStatus::APPROVED->value, (string) $rrr);
        }

        $this->invoiceBlocked = false;
        $this->unresolvedTransactionId = null;

        if ($isPaid) {
            session()->flash('success', 'The existing Remita payment was found and marked as paid. No new invoice was created.');
            $this->redirectRoute('student.dashboard', navigate: true);
            return;
        }

        session()->flash('success', 'The existing Remita reference was recovered. Continue using this invoice; no new invoice was created.');
        $this->redirectRoute('student.payment', ['studenttransaction' => $transaction->id], navigate: true);
    }

    private function isDefinitiveOrderNotFound(object $response): bool
    {
        $statusCode = (string) ($response->statuscode ?? '');
        if (in_array($statusCode, ['404', '0404'], true)) {
            return true;
        }

        $messages = strtolower(implode(' ', array_filter([
            $response->status ?? null,
            $response->message ?? null,
            $response->statusmessage ?? null,
            $response->statusMessage ?? null,
        ], 'is_string')));

        return str_contains($messages, 'transaction not found')
            || str_contains($messages, 'order not found')
            || str_contains($messages, 'no record found')
            || str_contains($messages, 'order does not exist');
    }

    private function retryRrrGenerationUsingExistingOrder(StudentTransaction $transaction): void
    {
        $lock = Cache::lock('school-fees-rrr-retry:' . $transaction->id, 60);
        if (!$lock->get()) {
            $this->message = 'A replacement request is already being checked. Wait a moment, then check Remita again.';
            return;
        }

        try {
            $transaction->refresh();
            if ($transaction->RRR) {
                $this->redirectRoute('student.payment', ['studenttransaction' => $transaction->id], navigate: true);
                return;
            }

            if ($transaction->status === 'RRR_RETRY_SENT') {
                $this->message = 'The system has already retried this order once. It is still waiting for Remita to return the reference.';
                return;
            }

            $user = auth()->user();
            $transaction->status = 'RRR_RETRY_SENT';
            $transaction->save();

            $data = [
                'userId' => $user->id,
                'transactionId' => $transaction->transaction_id,
                'amount' => $transaction->amount,
                'description' => $transaction->resource,
                'payerName' => $user->full_name,
                'payerPhone' => $user->phone,
                'payerEmail' => $user->email,
                'student_level_id' => $transaction->student_levels_id,
            ];
            $data['apiHash'] = hash('sha512', config('remita.settings.merchantid') .
                config('remita.settings.serviceid') . $data['transactionId'] .
                $data['amount'] . config('remita.settings.apikey'));

            $paymentService = app(PaymentService::class);
            $customFields = $paymentService->getSchoolFeesCustomFields($user->id);
            $retryResponse = $paymentService->generateInvoice($data, $customFields);
            $data['RRR'] = $retryResponse->RRR ?? null;
            $data['statuscode'] = $retryResponse->statuscode ?? null;
            $data['status'] = $retryResponse->status ?? null;

            if (empty($data['RRR'])) {
                Log::warning('Remita did not return an RRR after a single same-order retry.', [
                    'transaction_id' => $transaction->transaction_id,
                    'user_id' => $transaction->user_id,
                    'status' => $data['status'] ?? null,
                    'statuscode' => $data['statuscode'] ?? null,
                ]);
                $this->message = 'Remita confirmed no invoice existed, so the system retried the same order once. Remita has not returned the reference yet; check again shortly.';
                return;
            }

            $transactionService = app(StudentTransactionService::class);
            $transaction = $transactionService->attachGeneratedRrr($transaction, $data);
            $this->invoiceBlocked = false;
            $this->unresolvedTransactionId = null;
            session()->flash('success', 'Remita reference generated for the existing order. Continue with this invoice.');
            $this->redirectRoute('student.payment', ['studenttransaction' => $transaction->id], navigate: true);
        } catch (\Throwable $exception) {
            Log::error('Remita same-order invoice retry failed.', [
                'transaction_id' => $transaction->transaction_id,
                'user_id' => $transaction->user_id,
                'exception' => $exception->getMessage(),
            ]);
            $this->message = 'Remita could not complete the replacement request yet. Check the status again before trying another payment.';
        } finally {
            $lock->release();
        }
    }

    public function updatedSelectedInstallment(StudentTransactionService $service): void
    {
        $this->message = '';

        $user = auth()->user()->loadMissing(['academicDetail', 'proposedCourse']);
        $student = $user->academicDetail;
        $departmentId = $student?->department_id ?? $user->proposedCourse?->department_id;
        $departmentFees = $departmentId ? config('schoolfees.' . $departmentId) : null;
        if (!$departmentId || !is_array($departmentFees) || $departmentFees === []) {
            $this->amount = 0;
            $this->invoiceBlocked = true;
            $this->message = 'Your department or school-fee schedule is not available. Contact CIT to complete your academic record before requesting payment.';
            return;
        }

        $this->transactionId = $service->generateTransactionId("WUFPDHS");

        $configuredFee = $service->getSchoolFees($departmentId, $this->nextLevel);
        if ($configuredFee === null || (float) $configuredFee <= 0) {
            $this->amount = 0;
            $this->invoiceBlocked = true;
            $this->message = 'No school-fee amount is configured for your department and level. Contact CIT to configure the fee before requesting an invoice.';
            return;
        }

        $this->invoiceBlocked = false;
        $this->totalLevelAmount = (float) $configuredFee;
        
        if ($this->selectedInstallment === 'balance') {
            $this->amount = $this->remainingBalance;
        } elseif (is_numeric($this->selectedInstallment)) {
            $val = (float) $this->selectedInstallment;
            if ($val == 1) {
                // If student has already paid part fees, full payment means paying the remaining balance
                $this->amount = $this->remainingBalance > 0 ? $this->remainingBalance : $this->totalLevelAmount;
            } else {
                $this->amount = $val * $this->totalLevelAmount;
            }
        } else {
            $this->amount = 0;
        }

        $this->validatePayment($this->totalLevelAmount);
        $this->description = config('remita.schoolfees.description');
        $this->serviceid = config('remita.settings.serviceid');
    }

    public function validatePayment($totalLevelAmount): void
    {
        $this->totalPaid = (float) StudentTransaction::where([
            'user_id' => auth()->id(),
            'student_levels_id' => $this->nextLevel,
            'status' => TransactionStatus::APPROVED->value
        ])->sum('amount');

        $this->remainingBalance = max(0, $totalLevelAmount - $this->totalPaid);

        if ($this->remainingBalance <= 0) {
            $this->amount = 0;
            $this->message = 'You have already completed full school fees payment for this level.';
            return;
        }

        // Rule: Must pay 70% first before paying 30%
        if ($this->totalPaid == 0 && (string)$this->selectedInstallment === '0.3') {
            $this->amount = 0;
            $this->message = 'Payment failed! You must pay the 70% First Installment (or Full Payment) before paying the 30% Second Installment.';
            return;
        }

        // Rule: If 70% is already paid, student cannot select 70% again
        if ($this->totalPaid > 0 && (string)$this->selectedInstallment === '0.7') {
            $this->amount = 0;
            $this->message = 'You have already paid the 70% First Installment. Please select Second Installment (30%) or Remaining Balance.';
            return;
        }

        $currentAmount = $this->totalPaid + $this->amount;

        // Check if the student does not overpay
        if (round($currentAmount, 2) > round($totalLevelAmount, 2)) {
            $this->amount = 0;
            $this->message = 'Payment failed! Your selected payment exceeds the required remaining amount (Remaining: ' . config('remita.currency') . ' ' . number_format($this->remainingBalance, 2) . ').';
        }
    }

    public function render()
    {
        return view('livewire.transactions.school-fees-invoice');
    }
}
