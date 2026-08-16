<?php

namespace Tests\Unit\Services;

use App\Models\CompanyRequest;
use App\Models\EventRequest;
use App\Models\Payment;
use App\Models\TicketOrder;
use App\Services\PaymeraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymeraServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PaymeraService $paymeraService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymeraService = app(PaymeraService::class);
    }

    /**
     * UT-001: Test Paymera Payment Creation
     */
    public function test_create_payment_success(): void
    {
        Http::fake([
            '*/create-payment' => Http::response([
                'ErrorCode' => 0,
                'Data' => [
                    'id' => 'pay_123456',
                    'status' => 'P',
                    'amount' => 5000,
                ]
            ], 200),
        ]);

        $result = $this->paymeraService->createPayment(
            5000,
            'http://localhost/callback',
            'http://localhost/trigger'
        );

        $this->assertArrayHasKey('ErrorCode', $result);
        $this->assertEquals(0, $result['ErrorCode']);
    }

    /**
     * UT-002: Test Paymera Payment Creation Failure
     */
    public function test_create_payment_failure(): void
    {
        Http::fake([
            '*/create-payment' => Http::response(null, 500),
        ]);

        $this->expectException(\Exception::class);
        $this->paymeraService->createPayment(
            5000,
            'http://localhost/callback',
            'http://localhost/trigger'
        );
    }

    /**
     * UT-003: Test Get Payment Status
     */
    public function test_get_payment_status_success(): void
    {
        Http::fake([
            '*/get-payment-status/*' => Http::response([
                'ErrorCode' => 0,
                'Data' => ['status' => 'A']
            ], 200),
        ]);

        $result = $this->paymeraService->getPaymentStatus('pay_123456');

        $this->assertArrayHasKey('ErrorCode', $result);
        $this->assertEquals(0, $result['ErrorCode']);
    }

    /**
     * UT-004: Test Verify and Process Ticket Payment
     */
    public function test_verify_and_process_ticket_payment(): void
    {
        Http::fake([
            '*/get-payment-status/*' => Http::response([
                'ErrorCode' => 0,
                'Data' => ['status' => 'A']
            ], 200),
        ]);

        $order = TicketOrder::factory()->create();
        $payment = Payment::create([
            'uuid' => 'test-uuid',
            'payable_type' => TicketOrder::class,
            'payable_id' => $order->id,
            'paymera_payment_id' => 'pay_123456',
            'amount' => 1000,
            'currency' => 'SYP',
            'status' => 'pending',
        ]);

        $result = $this->paymeraService->verifyAndProcessPayment($payment);

        $this->assertTrue($result);
        $this->assertEquals('paid', $payment->fresh()->status);
    }

    /**
     * UT-005: Test Verify and Process Company Request Payment (Partial)
     */
    public function test_verify_and_process_company_request_payment_partial(): void
    {
        Http::fake([
            '*/get-payment-status/*' => Http::response([
                'ErrorCode' => 0,
                'Data' => ['status' => 'A']
            ], 200),
        ]);

        $companyRequest = CompanyRequest::factory()->create([
            'total_price' => 10000,
            'required_deposit' => 5000,
            'paid_amount' => 0,
        ]);

        $payment = Payment::create([
            'uuid' => 'test-uuid',
            'payable_type' => CompanyRequest::class,
            'payable_id' => $companyRequest->id,
            'paymera_payment_id' => 'pay_123456',
            'amount' => 3000,
            'currency' => 'SYP',
            'status' => 'pending',
        ]);

        $this->paymeraService->verifyAndProcessPayment($payment);

        $updatedRequest = $companyRequest->fresh();
        $this->assertEquals(3000, $updatedRequest->paid_amount);
        $this->assertEquals('partial_paid', $updatedRequest->payment_status);
    }

    /**
     * UT-006: Test Payment Idempotency
     */
    public function test_payment_idempotency(): void
    {
        $order = TicketOrder::factory()->create();
        $payment = Payment::create([
            'uuid' => 'test-uuid',
            'payable_type' => TicketOrder::class,
            'payable_id' => $order->id,
            'paymera_payment_id' => 'pay_123456',
            'amount' => 1000,
            'currency' => 'SYP',
            'status' => 'paid',
        ]);

        $result = $this->paymeraService->verifyAndProcessPayment($payment);

        $this->assertTrue($result);
    }

    /**
     * UT-007: Test Cancel Payment
     */
    public function test_cancel_payment(): void
    {
        Http::fake([
            '*/cancel-payment' => Http::response([
                'ErrorCode' => 0,
                'message' => 'Payment cancelled successfully'
            ], 200),
        ]);

        $result = $this->paymeraService->cancelPayment('pay_123456');

        $this->assertArrayHasKey('ErrorCode', $result);
    }
}
