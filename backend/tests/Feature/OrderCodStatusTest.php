<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCodStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_cod_order_is_labeled_as_waiting_to_be_processed_and_cannot_be_confirmed_paid(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Tanaman Hias',
            'slug' => 'tanaman-hias',
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Monstera',
            'price' => 50000,
            'stock' => 5,
        ]);
        $token = ApiTokenService::createToken($user);

        $orderResponse = $this->withToken($token)->postJson('/api/orders', [
            'recipient_name' => 'Pelanggan Test',
            'recipient_phone' => '08123456789',
            'shipping_address' => 'Jalan Kebun No. 1',
            'shipping_city' => 'Yogyakarta',
            'payment_method' => 'cod',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ]);

        $orderResponse
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Menunggu Diproses');

        $orderId = $orderResponse->json('data.id');

        $this->withToken($token)
            ->postJson("/api/orders/{$orderId}/confirm-payment")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pembayaran COD dilakukan saat pesanan diterima.');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'pending',
            'payment_method' => 'cod',
        ]);
    }
}