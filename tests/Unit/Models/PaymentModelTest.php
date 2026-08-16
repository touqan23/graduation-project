<?php

namespace Tests\Unit\Models;

use App\Models\CompanyRequest;
use App\Models\Payment;
use App\Models\TicketOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * UT-008: Test Payment Polymorphic Relation with TicketOrder
     */
    public function test_payment_morphs_to_ticket_order(): void
    {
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

        $this->assertInstanceOf(TicketOrder::class, $payment->payable);
        $this->assertEquals($order->id, $payment->payable->id);
    }

    /**
     * UT-009: Test Payment Polymorphic Relation with CompanyRequest
     */
    public function test_payment_morphs_to_company_request(): void
    {
        $request = CompanyRequest::factory()->create();
        $payment = Payment::create([
            'uuid' => 'test-uuid',
            'payable_type' => CompanyRequest::class,
            'payable_id' => $request->id,
            'paymera_payment_id' => 'pay_123456',
            'amount' => 5000,
            'currency' => 'SYP',
            'status' => 'pending',
        ]);

        $this->assertInstanceOf(CompanyRequest::class, $payment->payable);
        $this->assertEquals($request->id, $payment->payable->id);
    }

    /**
     * UT-010: Test Payment Amount Casting
     */
    public function test_payment_amount_casting(): void
    {
        $order = TicketOrder::factory()->create();
        $payment = Payment::create([
            'uuid' => 'test-uuid',
            'payable_type' => TicketOrder::class,
            'payable_id' => $order->id,
            'paymera_payment_id' => 'pay_123456',
            'amount' => '1234.56',
            'currency' => 'SYP',
            'status' => 'pending',
        ]);

        $this->assertIsFloat($payment->amount);
        $this->assertEquals(1234.56, $payment->amount);
    }

    /**
     * UT-011: Test Payment Gateway Response Casting
     */
    public function test_payment_gateway_response_casting(): void
    {
        $order = TicketOrder::factory()->create();
        $response = ['error' => false, 'code' => 0];
        $payment = Payment::create([
            'uuid' => 'test-uuid',
            'payable_type' => TicketOrder::class,
            'payable_id' => $order->id,
            'paymera_payment_id' => 'pay_123456',
            'amount' => 1000,
            'currency' => 'SYP',
            'status' => 'pending',
            'gateway_response' => $response,
        ]);

        $this->assertIsArray($payment->gateway_response);
        $this->assertEquals($response, $payment->gateway_response);
    }
}
