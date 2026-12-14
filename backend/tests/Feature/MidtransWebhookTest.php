<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\MidtransService;
use Tests\TestCase;
use Midtrans\Config as MidtransConfig;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_midtrans_client_verifies_tls_certificates_and_hostnames(): void
    {
        $this->app->make(MidtransService::class);

        $this->assertTrue(MidtransConfig::$curlOptions[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(2, MidtransConfig::$curlOptions[CURLOPT_SSL_VERIFYHOST]);
    }

    private function makeOrder(array $overrides = []): Order
    {
        $user = User::factory()->create();

        $order = Order::create(array_merge([
            'user_id'          => $user->id,
            'order_number'     => 'SPT-20261109-001',
            'midtrans_order_id' => 'SPT-20261109-001',
            'status'           => 'pending',
            'payment_method'   => 'va',
            'payment_status'   => PaymentStatus::MENUNGGU_PEMBAYARAN,
            'subtotal'         => 150000,
            'shipping_cost'    => 15000,
            'total'            => 165000,
            'courier'          => 'JNE Regular',
            'shipping_name'    => 'Test User',
            'shipping_phone'   => '081234567890',
            'shipping_address' => 'Jl. Test No.1',
            'shipping_city'    => 'Jakarta',
            'shipping_province' => 'DKI Jakarta',
            'shipping_postal'  => '10110',
        ], $overrides));

        return $order;
    }

    private function makeSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        $serverKey = config('midtrans.server_key', 'test-server-key');
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    private function webhookPayload(Order $order, string $transactionStatus, string $fraudStatus = 'accept'): array
    {
        $grossAmount = number_format($order->total, 2, '.', '');
        return [
            'order_id'           => $order->midtrans_order_id,
            'status_code'        => '200',
            'gross_amount'       => $grossAmount,
            'transaction_status' => $transactionStatus,
            'fraud_status'       => $fraudStatus,
            'transaction_id'     => 'TXN-' . uniqid(),
            'payment_type'       => 'bank_transfer',
            'signature_key'      => $this->makeSignature($order->midtrans_order_id, '200', $grossAmount),
        ];
    }

    // ── Tes Signature ───────────────────────────────────────────

    public function test_valid_signature_diproses()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'settlement');

        $response = $this->postJson('/api/midtrans/notification', $payload);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'payment_status' => PaymentStatus::LUNAS,
        ]);
    }

    public function test_signature_tidak_valid_ditolak_403()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'settlement');
        $payload['signature_key'] = 'signature-palsu';

        $response = $this->postJson('/api/midtrans/notification', $payload);

        $response->assertStatus(403);
        $this->assertDatabaseHas('orders', [
            'id'             => $order->id,
            'payment_status' => PaymentStatus::MENUNGGU_PEMBAYARAN,
        ]);
    }

    public function test_webhook_is_rejected_when_signature_secret_is_missing()
    {
        $order = $this->makeOrder();
        config([
            'midtrans.signature_key' => '',
            'midtrans.server_key' => '',
        ]);
        $payload = $this->webhookPayload($order, 'settlement');

        $this->postJson('/api/midtrans/notification', $payload)
            ->assertStatus(503)
            ->assertJsonPath('message', 'Webhook pembayaran belum dikonfigurasi.');

        $this->assertSame(PaymentStatus::MENUNGGU_PEMBAYARAN, $order->fresh()->payment_status);
        $this->assertDatabaseCount('payment_logs', 0);
    }

    // ── Mapping Status ──────────────────────────────────────────

    public function test_settlement_menjadi_lunas_dan_processing()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'settlement');

        $this->postJson('/api/midtrans/notification', $payload)->assertStatus(200);

        $order->refresh();
        $this->assertEquals(PaymentStatus::LUNAS, $order->payment_status);
        $this->assertEquals('processing', $order->status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_pending_mempertahankan_status_menunggu()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'pending');

        $this->postJson('/api/midtrans/notification', $payload)->assertStatus(200);

        $order->refresh();
        $this->assertEquals(PaymentStatus::MENUNGGU_PEMBAYARAN, $order->payment_status);
        $this->assertEquals('pending', $order->status);
    }

    public function test_expire_menjadi_kedaluwarsa_dan_cancelled()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'expire');

        $this->postJson('/api/midtrans/notification', $payload)->assertStatus(200);

        $order->refresh();
        $this->assertEquals(PaymentStatus::KEDALUWARSA, $order->payment_status);
        $this->assertEquals('cancelled', $order->status);
    }

    public function test_cancel_menjadi_dibatalkan()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'cancel');

        $this->postJson('/api/midtrans/notification', $payload)->assertStatus(200);

        $order->refresh();
        $this->assertEquals(PaymentStatus::DIBATALKAN, $order->payment_status);
        $this->assertEquals('cancelled', $order->status);
    }

    public function test_capture_fraud_challenge_menjadi_diperiksa()
    {
        $order   = $this->makeOrder();
        $payload = $this->webhookPayload($order, 'capture', 'challenge');

        $this->postJson('/api/midtrans/notification', $payload)->assertStatus(200);

        $order->refresh();
        $this->assertEquals(PaymentStatus::DIPERIKSA, $order->payment_status);
    }

    // ── Idempotensi ─────────────────────────────────────────────

    public function test_notifikasi_ulang_tidak_mengubah_status_lunas()
    {
        $order = $this->makeOrder([
            'payment_status' => PaymentStatus::LUNAS,
            'status'         => 'processing',
        ]);

        // Kirim notifikasi 'pending' setelah order sudah LUNAS
        $payload = $this->webhookPayload($order, 'pending');

        $this->postJson('/api/midtrans/notification', $payload)->assertStatus(200);

        $order->refresh();
        // Harus tetap LUNAS, tidak boleh turun ke MENUNGGU
        $this->assertEquals(PaymentStatus::LUNAS, $order->payment_status);
        $this->assertEquals('processing', $order->status);
    }

    public function test_late_settlement_does_not_reopen_a_cancelled_order()
    {
        $order = $this->makeOrder([
            'status' => 'cancelled',
            'payment_status' => PaymentStatus::DIBATALKAN,
        ]);
        $payload = $this->webhookPayload($order, 'settlement');

        $this->postJson('/api/midtrans/notification', $payload)->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(PaymentStatus::LUNAS, $order->fresh()->payment_status);
    }

    // ── Keamanan (IDOR) ─────────────────────────────────────────

    public function test_payment_endpoint_hanya_bisa_diakses_pemilik_order()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $orderA = $this->makeOrder(['user_id' => $userA->id]);
        $tokenB = $userB->createToken('test')->plainTextToken;

        // User B mencoba mengakses order milik User A
        $response = $this->withHeaders(['Authorization' => "Bearer {$tokenB}"])
            ->postJson("/api/orders/{$orderA->id}/payment");

        $response->assertStatus(404);
    }

    public function test_payment_endpoint_requires_midtrans_configuration_instead_of_local_success()
    {
        $user = User::factory()->create();
        $order = $this->makeOrder(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;
        config(['midtrans.server_key' => '']);

        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson("/api/orders/{$order->id}/payment");

        $response->assertStatus(503)
            ->assertJsonPath('message', 'Pembayaran belum dikonfigurasi. Silakan hubungi administrator.');
        $this->assertNull($order->fresh()->snap_token);
        $this->assertSame(PaymentStatus::MENUNGGU_PEMBAYARAN, $order->fresh()->payment_status);
        $this->post("/payment/snap-popup/{$order->id}/pay")->assertNotFound();
    }

    public function test_gateway_failure_does_not_create_a_local_success_or_expose_provider_error()
    {
        $user = User::factory()->create();
        $order = $this->makeOrder(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;
        $this->mock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('isConfigured')->once()->andReturn(true);
            $mock->shouldReceive('createSnapTransaction')
                ->once()
                ->andThrow(new \RuntimeException('sensitive provider detail'));
        });

        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson("/api/orders/{$order->id}/payment");

        $response->assertStatus(502)
            ->assertJsonPath('message', 'Pembayaran belum dapat diproses. Silakan coba lagi nanti.')
            ->assertDontSee('sensitive provider detail');
        $this->assertNull($order->fresh()->snap_token);
        $this->assertSame(PaymentStatus::MENUNGGU_PEMBAYARAN, $order->fresh()->payment_status);
    }

    public function test_payment_status_requires_midtrans_configuration_instead_of_mock_status()
    {
        $user = User::factory()->create();
        $order = $this->makeOrder(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;
        $this->mock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('isConfigured')->once()->andReturn(false);
            $mock->shouldNotReceive('getStatus');
        });

        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson("/api/orders/{$order->id}/payment/status");

        $response->assertStatus(503)
            ->assertJsonPath('message', 'Pengecekan pembayaran belum dikonfigurasi. Silakan hubungi administrator.')
            ->assertJsonMissingPath('success');
    }

    public function test_midtrans_status_failure_returns_a_generic_gateway_error()
    {
        $user = User::factory()->create();
        $order = $this->makeOrder(['user_id' => $user->id]);
        $token = $user->createToken('test')->plainTextToken;
        $this->mock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('isConfigured')->once()->andReturn(true);
            $mock->shouldReceive('getStatus')
                ->once()
                ->andThrow(new \RuntimeException('sensitive provider detail'));
        });

        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson("/api/orders/{$order->id}/payment/status");

        $response->assertStatus(502)
            ->assertJsonPath('message', 'Status pembayaran belum dapat diperiksa. Silakan coba lagi nanti.')
            ->assertDontSee('sensitive provider detail');
        $this->assertSame(PaymentStatus::MENUNGGU_PEMBAYARAN, $order->fresh()->payment_status);
    }

    public function test_status_polling_does_not_reopen_a_cancelled_order_after_late_settlement()
    {
        $user = User::factory()->create();
        $order = $this->makeOrder([
            'user_id' => $user->id,
            'status' => 'cancelled',
            'payment_status' => PaymentStatus::DIBATALKAN,
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $this->mock(MidtransService::class, function ($mock) {
            $mock->shouldReceive('isConfigured')->once()->andReturn(true);
            $mock->shouldReceive('getStatus')->once()->andReturn((object) [
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'transaction_id' => 'TXN-LATE-SETTLEMENT',
                'payment_type' => 'qris',
            ]);
        });

        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson("/api/orders/{$order->id}/payment/status")
            ->assertOk()
            ->assertJsonPath('order.status', 'cancelled')
            ->assertJsonPath('payment_status', PaymentStatus::LUNAS);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(PaymentStatus::LUNAS, $order->fresh()->payment_status);
    }

    // ── Validasi gross_amount ───────────────────────────────────

    public function test_gross_amount_tidak_cocok_ditolak()
    {
        $order = $this->makeOrder();

        $grossAmount = '999999.00'; // sengaja salah
        $payload     = [
            'order_id'           => $order->midtrans_order_id,
            'status_code'        => '200',
            'gross_amount'       => $grossAmount,
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'transaction_id'     => 'TXN-X',
            'payment_type'       => 'bank_transfer',
            'signature_key'      => $this->makeSignature($order->midtrans_order_id, '200', $grossAmount),
        ];

        $response = $this->postJson('/api/midtrans/notification', $payload);
        $response->assertStatus(422);
    }

    public function test_midtrans_webhook_alias_endpoint()
    {
        $order = $this->makeOrder();
        $gross = (string) $order->total . '.00';
        $payload = [
            'order_id'           => $order->midtrans_order_id,
            'status_code'        => '200',
            'gross_amount'       => $gross,
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'transaction_id'     => 'TXN-WEBHOOK-1',
            'payment_type'       => 'qris',
            'signature_key'      => $this->makeSignature($order->midtrans_order_id, '200', $gross),
        ];

        $response = $this->postJson('/api/midtrans/webhook', $payload);
        $response->assertStatus(200);
        $this->assertEquals(PaymentStatus::LUNAS, $order->fresh()->payment_status);
    }

    public function test_check_payment_status_endpoint_forbidden_for_other_user()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $orderA = $this->makeOrder(['user_id' => $userA->id]);
        $tokenB = $userB->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => "Bearer {$tokenB}"])
            ->getJson("/api/orders/{$orderA->id}/payment/status");

        $response->assertStatus(404);
    }
}
