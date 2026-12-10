<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\StudentTransactionService;
use App\Services\TransactionService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RemitaOrderReconciliationTest extends TestCase
{
    public function test_it_looks_up_remita_status_by_order_id_and_returns_the_rrr(): void
    {
        Config::set('remita.settings.merchantid', 'merchant-test');
        Config::set('remita.settings.apikey', 'api-key-test');
        Config::set('remita.settings.invoice_url', 'https://login.remita.net/remita/exapp/api/v1/send/api/echannelsvc/merchant/api/paymentinit');
        Http::fake([
            '*' => Http::response('{"status":"01","RRR":"123456789012","orderId":"PG-ORDER-001","amount":25000}', 200),
        ]);

        $response = app(TransactionService::class)->getTransactionStatusByOrderId('PG-ORDER-001');

        $this->assertSame('123456789012', $response->RRR);
        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/remita/ecomm/merchant-test/PG-ORDER-001/')
                && str_ends_with($request->url(), '/orderstatus.reg');
        });
    }

    public function test_it_does_not_retry_remita_or_save_without_an_rrr(): void
    {
        Http::fake();

        try {
            app(StudentTransactionService::class)->createPayment([
                'transactionId' => 'PG-ORDER-NO-RRR',
                'amount' => 25000,
                'description' => 'Postgraduate School Fees',
            ]);
            $this->fail('A transaction without an RRR must not be saved.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('did not return an RRR', $exception->getMessage());
        }

        Http::assertNothingSent();
    }
}
