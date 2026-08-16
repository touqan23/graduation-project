<?php

namespace Tests\Unit\Models;

use App\Models\Payment;
use App\Models\Ticket;
use App\Models\TicketOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketOrderModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * UT-012: Test TicketOrder HasMany Tickets Relation
     */
    public function test_ticket_order_has_many_tickets(): void
    {
        $order = TicketOrder::factory()
            ->has(Ticket::factory()->count(3))
            ->create();

        $this->assertCount(3, $order->tickets);
    }

    /**
     * UT-013: Test TicketOrder MorphMany Payments Relation
     */
    public function test_ticket_order_morph_many_payments(): void
    {
        $order = TicketOrder::factory()->create();
        $payment1 = Payment::create([
            'uuid' => 'uuid-1',
            'payable_type' => TicketOrder::class,
            'payable_id' => $order->id,
            'paymera_payment_id' => 'pay_1',
            'amount' => 500,
            'currency' => 'SYP',
            'status' => 'pending',
        ]);
        $payment2 = Payment::create([
            'uuid' => 'uuid-2',
            'payable_type' => TicketOrder::class,
            'payable_id' => $order->id,
            'paymera_payment_id' => 'pay_2',
            'amount' => 500,
            'currency' => 'SYP',
            'status' => 'pending',
        ]);

        $this->assertCount(2, $order->payments);
    }

    /**
     * UT-014: Test TicketOrder Total Amount Casting
     */
    public function test_ticket_order_total_amount_casting(): void
    {
        $order = TicketOrder::create([
            'uuid' => 'test-uuid',
            'guest_id' => 'guest-123',
            'total_amount' => '2500.50',
            'payment_status' => 'unpaid',
            'expires_at' => now()->addHours(2),
        ]);

        $this->assertIsFloat($order->total_amount);
        $this->assertEquals(2500.50, $order->total_amount);
    }
}
