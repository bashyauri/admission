<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class TransactionService
{

    public static function hasPaid(string $paymentType): bool
    {
        return  Transaction::where([
            'resource' => $paymentType,
            'user_id' => Auth::id(),
            'status' => TransactionStatus::APPROVED,
            'acad_session' => app(AcademicSessionService::class)->getAcademicSession(Auth::user())

        ])->exists();
    }

    public function hasInvoice(string $paymentType)
    {
        return Transaction::where(['user_id' => Auth::id(), 'resource' => $paymentType, 'acad_session' => app(AcademicSessionService::class)->getAcademicSession(Auth::user())])
            ->whereNotNull('RRR')
            ->exists();
    }
    public function generateTransactionId(string $alias): string
    {
        $transcId = substr(md5(uniqid(rand(), true)), 0, 4);
        $tran = strtoupper($transcId);
        return $alias . date("Ymd") . $tran;
    }
    public function generateInvoice(array $data, $customFields = null)
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'remitaConsumerKey=' . config('remita.settings.merchantid') . ',remitaConsumerToken=' . $data['apiHash']
        ])
            ->post(config('remita.settings.invoice_url'), [
                "serviceTypeId" => config('remita.settings.serviceid'),
                "amount" => $data['amount'],
                "orderId" => $data['transactionId'],
                "payerName" => $data['payerName'],
                "payerEmail" => $data['payerEmail'],
                "payerPhone" => $data['payerPhone'],
                "description" => $data['description'],

            ]);


        return TransactionService::convertJsonToArray($response->body());
    }
    public static function convertJsonToArray(string $response = '', bool $assoc = false): object
    {
        if (empty($response) || !is_string($response) || strlen($response) === 0) {
            return (object)[];
        }
        $response = trim($response);
        if ($response === '' || !isset($response[0])) {
            return (object)[];
        }
        if ($response[0] !== '[' && $response[0] !== '{') { // we have JSONP
            $start = strpos($response, '(');
            if ($start === false) {
                return (object)[];
            }
            $response = substr($response, $start);
            $decoded = json_decode(trim($response, '();'), $assoc);
            return $decoded === null ? (object)[] : $decoded;
        }
        $decoded = json_decode($response, $assoc);
        return $decoded === null ? (object)[] : $decoded;
    }
    public function createPayment($data)
    {
        if (empty($data['RRR'])) {
            throw new \UnexpectedValueException('Remita did not return an RRR. The invoice was not saved.');
        }

        $userId = $data['user_id'] ?? $data['userId'] ?? auth()->id();

        if (!empty($data['transactionId'])) {
            return Transaction::create([
                'transaction_id' => $data['transactionId'],
                'user_id' => $userId,
                'amount' => $data['amount'],
                'date' => now(),
                'status' => $data['statuscode'] ?? $data['status'] ?? '025',
                'resource' => $data['description'],
                'RRR' => $data['RRR'] ?? null,
                'acad_session' => app(AcademicSessionService::class)->getAcademicSession(User::find($userId) ?? auth()->user())
            ]);
        }

        throw new \InvalidArgumentException('A transaction ID is required to save the invoice.');
    }
    public function updateTransactionStatus(string $status, string $rrr)
    {

        Transaction::where('RRR', $rrr)->update(['status' => $status]);
    }
    public static function getTransactionStatus(string $rrr): object
    {
        $apiKey = config('remita.settings.apikey');
        $merchantId = config('remita.settings.merchantid');
        $valuesToHash = $rrr . $apiKey . $merchantId;
        $hash = hash('sha512', $valuesToHash);

        $url = 'https://login.remita.net/remita/exapp/api/v1/send/api/echannelsvc/' .
            $merchantId . '/' . $rrr . '/' . $hash . '/status.reg';

        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $hash
        ];


        // Keep the upstream request shorter than the queue job timeout so a
        // slow Remita response cannot consume the worker's entire time budget.
        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->withHeaders($headers)
            ->get($url);


        return TransactionService::convertJsonToArray($response->body());
    }

    public function getTransactionStatusByOrderId(string $orderId): object
    {
        $apiKey = config('remita.settings.apikey');
        $merchantId = config('remita.settings.merchantid');
        $hash = hash('sha512', $orderId . $apiKey . $merchantId);

        $invoiceUrl = (string) config('remita.settings.invoice_url');
        $invoiceUrlParts = parse_url($invoiceUrl);
        $origin = isset($invoiceUrlParts['scheme'], $invoiceUrlParts['host'])
            ? $invoiceUrlParts['scheme'] . '://' . $invoiceUrlParts['host'] . (isset($invoiceUrlParts['port']) ? ':' . $invoiceUrlParts['port'] : '')
            : 'https://login.remita.net';

        $url = rtrim($origin, '/') . '/remita/ecomm/' . rawurlencode((string) $merchantId) . '/' .
            rawurlencode($orderId) . '/' . $hash . '/orderstatus.reg';

        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->get($url);

        return self::convertJsonToArray($response->body());
    }
}
