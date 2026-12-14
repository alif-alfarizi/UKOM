<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderAndCartApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithToken(): array
    {
        $user = User::factory()->create([
            'role' => 'USER',
        ]);
        $token = $user->createToken('test-token')->plainTextToken;
        return [$user, $token];
    }

    public function test_cart_crud_flow()
    {
        [$user, $token] = $this->createUserWithToken();
        $product = Product::factory()->create([
            'stock' => 10,
            'price' => 200000,
            'sale_price' => 180000,
        ]);

        $headers = ['Authorization' => "Bearer {$token}"];

        // Add to cart
        $addRes = $this->withHeaders($headers)->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity'   => 2,
            'size'       => '42',
        ]);
        $addRes->assertStatus(200)
               ->assertJsonPath('subtotal', 360000)
               ->assertJsonPath('count', 2);

        $cartItemId = $addRes->json('data.0.id');

        // Update quantity
        $updateRes = $this->withHeaders($headers)->putJson("/api/cart/{$cartItemId}", [
            'quantity' => 3,
        ]);
        $updateRes->assertStatus(200)
                  ->assertJsonPath('subtotal', 540000)
                  ->assertJsonPath('count', 3);

        // Delete item
        $delRes = $this->withHeaders($headers)->deleteJson("/api/cart/{$cartItemId}");
        $delRes->assertStatus(200)
               ->assertJsonPath('count', 0);
    }

    public function test_create_order_calculates_price_server_side_and_decrements_stock()
    {
        [$user, $token] = $this->createUserWithToken();
        $headers = ['Authorization' => "Bearer {$token}"];

        ShippingRate::create([
            'courier'     => 'JNE',
            'service'     => 'Regular',
            'base_cost'   => 15000,
            'cost_per_kg' => 10000,
            'etd_days'    => '1-2 Hari',
            'is_active'   => true,
        ]);

        $product = Product::factory()->create([
            'stock'       => 10,
            'price'       => 500000,
            'sale_price'  => null,
            'weight_gram' => 500,
        ]);

        // Simpan 2 item ke cart
        CartItem::create([
            'user_id'    => $user->id,
            'product_id' => $product->id,
            'size'       => '41',
            'quantity'   => 2,
        ]);

        // Checkout: client mencoba manipulasi harga 1 rupiah
        $checkoutData = [
            'shipping_name'  => 'Penerima Test',
            'phone'          => '081234567890',
            'address'        => 'Jl. Thamrin No. 1',
            'city'           => 'Jakarta Pusat',
            'province'       => 'DKI Jakarta',
            'postal_code'    => '10310',
            'courier'        => 'JNE Regular',
            'shipping_cost'  => 1, // sengaja manipulasi
            'payment_method' => 'online',
        ];

        $res = $this->withHeaders($headers)->postJson('/api/orders', $checkoutData);
        $res->assertStatus(201);

        $orderData = $res->json('data');
        // Subtotal harus 2 * 500000 = 1.000.000
        $this->assertEquals(1000000, $orderData['subtotal']);
        // Ongkir dihitung server dari JNE Regular (15.000)
        $this->assertEquals(15000, $orderData['shipping_cost']);
        // Total harus 1.015.000
        $this->assertEquals(1015000, $orderData['total']);

        // Stok produk harus berkurang dari 10 menjadi 8
        $this->assertEquals(8, $product->fresh()->stock);

        // Keranjang belanja harus kosong
        $this->assertDatabaseMissing('cart_items', ['user_id' => $user->id]);
    }

    public function test_user_cannot_access_other_users_order()
    {
        [$userA] = $this->createUserWithToken();
        [$userB] = $this->createUserWithToken();

        $product = Product::factory()->create(['stock' => 10, 'price' => 100000]);

        // User A membuat order
        Sanctum::actingAs($userA);
        $orderRes = $this->postJson('/api/orders', [
            'shipping_name'  => 'User A',
            'phone'          => '081111111111',
            'address'        => 'Alamat A',
            'city'           => 'Jakarta',
            'payment_method' => 'online',
            'direct_item'    => [
                'product_id' => $product->id,
                'quantity'   => 1,
            ],
        ]);

        $orderId = $orderRes->json('data.id');

        // User B mencoba mengakses detail order milik User A
        Sanctum::actingAs($userB);
        $res = $this->getJson("/api/orders/{$orderId}");

        $res->assertStatus(404);
    }

    public function test_cancel_order_restores_product_stock()
    {
        [$user, $token] = $this->createUserWithToken();
        $headers = ['Authorization' => "Bearer {$token}"];

        $product = Product::factory()->create(['stock' => 5, 'price' => 100000]);

        $orderRes = $this->withHeaders($headers)
            ->postJson('/api/orders', [
                'shipping_name'  => 'Test Restock',
                'phone'          => '081234567890',
                'address'        => 'Alamat Test',
                'city'           => 'Surabaya',
                'payment_method' => 'online',
                'direct_item'    => [
                    'product_id' => $product->id,
                    'quantity'   => 2,
                ],
            ]);

        $orderId = $orderRes->json('data.id');
        $this->assertEquals(3, $product->fresh()->stock);

        // Batalkan pesanan
        $cancelRes = $this->withHeaders($headers)->putJson("/api/orders/{$orderId}/cancel");
        $cancelRes->assertStatus(200);

        // Stok harus kembali menjadi 5
        $this->assertEquals(5, $product->fresh()->stock);
    }

    public function test_customer_cannot_cancel_a_paid_order_before_refund_support_exists()
    {
        [$user, $token] = $this->createUserWithToken();
        $headers = ['Authorization' => "Bearer {$token}"];
        $product = Product::factory()->create(['stock' => 5, 'price' => 100000]);

        $response = $this->withHeaders($headers)->postJson('/api/orders', [
            'shipping_name' => 'Paid Order',
            'phone' => '081234567890',
            'address' => 'Alamat Test',
            'city' => 'Surabaya',
            'payment_method' => 'online',
            'direct_item' => [
                'product_id' => $product->id,
                'quantity' => 2,
            ],
        ])->assertCreated();

        $order = Order::findOrFail($response->json('data.id'));
        $order->update([
            'status' => 'processing',
            'payment_status' => PaymentStatus::LUNAS,
        ]);

        $this->withHeaders($headers)
            ->putJson("/api/orders/{$order->id}/cancel")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['order']);

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(PaymentStatus::LUNAS, $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock);
    }
}
