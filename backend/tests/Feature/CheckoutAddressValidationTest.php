<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAddressValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_rejects_invalid_contact_and_address_limits(): void
    {
        [$user, $product, $token] = $this->checkoutFixtures();
        $payload = $this->validPayload($product->id);
        $payload['recipient_name'] = str_repeat('N', 121);
        $payload['recipient_phone'] = '08abc12345';
        $payload['shipping_address'] = str_repeat('J', 501);
        $payload['shipping_city'] = str_repeat('K', 121);
        $payload['postal_code'] = '12A45';

        $this->withToken($token)
            ->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'recipient_name',
                'recipient_phone',
                'shipping_address',
                'shipping_city',
                'postal_code',
            ]);
    }

    public function test_checkout_accepts_normal_phone_and_postal_code_lengths(): void
    {
        [$user, $product, $token] = $this->checkoutFixtures();
        $payload = $this->validPayload($product->id);
        $payload['recipient_phone'] = '081234567890';
        $payload['postal_code'] = '55281';

        $this->withToken($token)
            ->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.recipient_phone', '081234567890')
            ->assertJsonPath('data.postal_code', '55281');
    }

    private function checkoutFixtures(): array
    {
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Tanaman Hias',
            'slug' => 'tanaman-hias-' . $user->id,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Monstera',
            'price' => 50000,
            'stock' => 5,
        ]);

        return [$user, $product, ApiTokenService::createToken($user)];
    }

    private function validPayload(int $productId): array
    {
        return [
            'recipient_name' => 'Pelanggan Test',
            'recipient_phone' => '081234567890',
            'shipping_address' => 'Jalan Kebun No. 1',
            'shipping_city' => 'Yogyakarta',
            'postal_code' => null,
            'payment_method' => 'bank_transfer',
            'items' => [[
                'product_id' => $productId,
                'quantity' => 1,
            ]],
        ];
    }
}