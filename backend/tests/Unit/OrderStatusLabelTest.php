<?php

namespace Tests\Unit;

use App\Models\Order;
use Tests\TestCase;

class OrderStatusLabelTest extends TestCase
{
    public function test_pending_status_label_matches_payment_method(): void
    {
        $codOrder = new Order(['status' => 'pending', 'payment_method' => 'cod']);
        $transferOrder = new Order(['status' => 'pending', 'payment_method' => 'bank_transfer']);

        $this->assertSame('Menunggu Diproses', $codOrder->status_label);
        $this->assertSame('Menunggu Pembayaran', $transferOrder->status_label);
    }
}