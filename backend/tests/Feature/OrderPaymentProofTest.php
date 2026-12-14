<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_uploads_payment_proof_without_marking_order_paid(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $order = $this->createOrder($user);
        $token = ApiTokenService::createToken($user);

        $response = $this->withToken($token)->post('/api/orders/' . $order->id . '/payment-proof', [
            'payment_proof' => UploadedFile::fake()->create('transfer.pdf', 10, 'application/pdf'),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Menunggu Verifikasi Pembayaran')
            ->assertJsonPath('data.payment_proof_extension', 'pdf')
            ->assertJsonPath('message', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.');

        $paymentProof = $order->fresh()->payment_proof;
        $this->assertNotNull($paymentProof);
        Storage::disk('local')->assertExists($paymentProof);
        Storage::disk('public')->assertMissing($paymentProof);
        $downloadResponse = $this->withToken($token)
            ->get('/api/orders/' . $order->id . '/payment-proof')
            ->assertOk();
        $downloadResponse
            ->assertDownload()
            ->assertStreamedContent(Storage::disk('local')->get($paymentProof));

        $otherUser = User::factory()->create();
        $this->withToken(ApiTokenService::createToken($otherUser))
            ->get('/api/orders/' . $order->id . '/payment-proof')
            ->assertNotFound();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending',
            'payment_proof' => $paymentProof,
        ]);

        $this->withToken($token)
            ->postJson('/api/orders/' . $order->id . '/confirm-payment')
            ->assertStatus(422);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    }

    public function test_cod_orders_cannot_receive_payment_proofs(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $order = $this->createOrder($user, 'cod');
        $token = ApiTokenService::createToken($user);

        $this->withToken($token)
            ->post('/api/orders/' . $order->id . '/payment-proof', [
                'payment_proof' => UploadedFile::fake()->create('transfer.pdf', 10, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Pesanan COD tidak memerlukan bukti pembayaran.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_proof' => null,
            'status' => 'pending',
        ]);
    }

    public function test_only_admin_can_download_a_customer_payment_proof(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $order = $this->createOrder($owner);
        $contents = "%PDF-1.4\nproof\n%%EOF";
        $path = 'payment-proofs/proof.pdf';
        Storage::disk('local')->put($path, $contents);
        $order->update(['payment_proof' => $path]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/orders/' . $order->id . '/payment-proof')
            ->assertOk()
            ->assertDownload('bukti-pembayaran-' . $order->order_number . '.pdf')
            ->assertStreamedContent($contents);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get('/admin/orders/' . $order->id . '/payment-proof')
            ->assertForbidden();
    }

    public function test_web_customer_can_upload_and_preview_image_payment_proof_and_admin_can_preview_inline(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder($owner);

        $this->actingAs($owner)
            ->post('/orders/' . $order->id . '/confirm-payment', [
                'payment_proof' => UploadedFile::fake()->image('bukti-transfer.png'),
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertNotNull($order->payment_proof);
        $this->assertSame('pending', $order->status);
        $this->assertTrue($order->hasImagePaymentProof());
        Storage::disk('local')->assertExists($order->payment_proof);

        $this->actingAs($owner)
            ->get('/orders/' . $order->id . '/payment-proof')
            ->assertOk();

        $this->actingAs($otherUser)
            ->get('/orders/' . $order->id . '/payment-proof')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/orders/' . $order->id . '/payment-proof?inline=1')
            ->assertOk();
    }

    private function createOrder(User $user, string $paymentMethod = 'bank_transfer'): Order
    {
        return $user->orders()->create([
            'order_number' => 'KJF-PROOF-' . $user->id . '-' . $paymentMethod,
            'recipient_name' => 'Pelanggan Test',
            'recipient_phone' => '08123456789',
            'shipping_address' => 'Jalan Kebun No. 1',
            'shipping_city' => 'Yogyakarta',
            'total_amount' => 50000,
            'shipping_cost' => 0,
            'payment_method' => $paymentMethod,
            'status' => 'pending',
        ]);
    }
}