<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_dashboard(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('role', 'ADMIN')->first();

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Dashboard');
    }

    public function test_inactive_admin_cannot_access_the_admin_area(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('error', 'Akun tidak aktif. Hubungi administrator.');
    }

    public function test_admin_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', [
                'login' => 'missing@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHas('error');
        }

        $this->post('/admin/login', [
            'login' => 'missing@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_admin_cannot_cancel_a_paid_order_without_refund_support(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock' => 3, 'sold_count' => 2]);
        $order = Order::factory()->create([
            'status' => 'processing',
            'payment_method' => 'online',
            'payment_status' => PaymentStatus::LUNAS,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => $product->price,
            'quantity' => 2,
            'subtotal' => $product->price * 2,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.updateStatus', $order), ['status' => 'cancelled'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Pesanan yang sudah lunas tidak dapat dibatalkan sebelum proses refund tersedia.');

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(PaymentStatus::LUNAS, $order->fresh()->payment_status);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_admin_cannot_mark_unpaid_online_order_as_delivered(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create([
            'status' => 'processing',
            'payment_method' => 'online',
            'payment_status' => PaymentStatus::MENUNGGU_PEMBAYARAN,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.orders.updateStatus', $order), ['status' => 'delivered'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Pesanan online harus lunas sebelum ditandai selesai.');

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(PaymentStatus::MENUNGGU_PEMBAYARAN, $order->fresh()->payment_status);
    }

    public function test_admin_cannot_reject_a_paid_order_as_a_substitute_for_refund(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::factory()->create([
            'status' => 'processing',
            'payment_status' => PaymentStatus::LUNAS,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.reject', $order), ['reason' => 'Test'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Pembayaran yang sudah lunas tidak dapat ditolak tanpa proses refund.');

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(PaymentStatus::LUNAS, $order->fresh()->payment_status);
    }

    public function test_admin_can_access_products(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(CategorySeeder::class);
        $admin = User::where('role', 'ADMIN')->first();
        $response = $this->actingAs($admin)->get('/admin/products');
        $response->assertStatus(200);
    }

    public function test_admin_login_page_does_not_expose_demo_credentials(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertDontSee('Kredensial Demo Developer')
            ->assertDontSee('Admin123!')
            ->assertDontSee('Isi Otomatis')
            ->assertDontSee('cf-turnstile')
            ->assertDontSee('Verifikasi keamanan belum dikonfigurasi')
            ->assertSee('type="submit" id="submitBtn"', false);
    }

    public function test_admin_can_toggle_featured_and_the_api_updates_immediately(): void
    {
        $this->seed(CategorySeeder::class);
        $admin = User::factory()->admin()->create();
        $category = Category::where('slug', 'sepatu-lari')->firstOrFail();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => true,
            'is_featured' => false,
        ]);
        $productData = [
            'category_id' => $category->id,
            'name' => $product->name,
            'brand' => $product->brand,
            'price' => $product->price,
            'stock' => $product->stock,
            'sizes' => '40,41',
            'colors' => 'Black',
            'weight' => 300,
        ];

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $productData + ['is_featured' => '1'])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_featured' => true]);
        $this->getJson('/api/products/featured')
            ->assertOk()
            ->assertJsonFragment(['id' => $product->id]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), $productData)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_featured' => false]);
        $this->getJson('/api/products/featured')
            ->assertOk()
            ->assertJsonMissing(['id' => $product->id]);
    }

    public function test_admin_can_update_product_name_when_uploading_a_new_image(): void
    {
        $this->seed(CategorySeeder::class);
        $admin = User::factory()->admin()->create();
        $category = Category::where('slug', 'sepatu-lari')->firstOrFail();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Nama Produk Lama',
        ]);
        $imageContents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true
        );
        $this->assertIsString($imageContents);

        $this->actingAs($admin)
            ->post(route('admin.products.update', $product), [
                '_method' => 'PUT',
                'category_id' => $category->id,
                'name' => 'Nama Produk Baru',
                'brand' => $product->brand,
                'price' => $product->price,
                'stock' => $product->stock,
                'sizes' => '40,41',
                'colors' => 'Black',
                'weight' => 300,
                'image_file' => UploadedFile::fake()->createWithContent('new-image.png', $imageContents),
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Nama Produk Baru',
        ]);
    }

    public function test_non_admin_cannot_toggle_product_featured_status(): void
    {
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();
        $category = Category::where('slug', 'sepatu-lari')->firstOrFail();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'is_featured' => false,
        ]);

        $this->actingAs($user)
            ->put(route('admin.products.update', $product), [
                'category_id' => $category->id,
                'name' => $product->name,
                'brand' => $product->brand,
                'price' => $product->price,
                'stock' => $product->stock,
                'is_featured' => '1',
            ])
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_featured' => false]);
    }

    public function test_product_list_renders_a_safe_delete_confirmation_form(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'name' => 'Boots "Limited" <script>alert("x")</script>',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.products.index'));

        $response->assertOk()
            ->assertSee('data-delete-product', false)
            ->assertSee('data-delete-url="'.e(route('admin.products.destroy', $product)).'"', false)
            ->assertSee('data-product-name="'.e($product->name).'"', false)
            ->assertSee('href="'.e(route('admin.products.edit', $product)).'"', false)
            ->assertSee('id="deleteCancel" type="button"', false)
            ->assertSee("cancelButton.addEventListener('click', closeDeleteModal);", false)
            ->assertSee('Produk yang dihapus tidak dapat dikembalikan.')
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_admin_can_delete_product_without_removing_order_history(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $order = Order::factory()->create();
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'image_url' => $product->image_url,
            'price' => $product->price,
            'quantity' => 2,
            'subtotal' => $product->price * 2,
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', "Produk '{$product->name}' berhasil dihapus.");
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('order_items', [
            'id' => $orderItem->id,
            'order_id' => $order->id,
            'product_id' => null,
            'product_name' => $product->name,
            'price' => $product->price,
            'quantity' => 2,
        ]);
        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee("Produk '{$product->name}' berhasil dihapus.")
            ->assertDontSee('data-product-name="'.e($product->name).'"', false);
    }

    public function test_database_constraint_failure_keeps_product_and_shows_error(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        Schema::create('product_delete_restrictions', function ($table) {
            $table->foreignId('product_id')->constrained('products');
        });
        DB::table('product_delete_restrictions')->insert(['product_id' => $product->id]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error', 'Produk tidak dapat dihapus saat ini. Tidak ada perubahan yang diterapkan; silakan coba lagi.');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Produk tidak dapat dihapus saat ini.');
    }

    public function test_non_admin_cannot_delete_a_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_deleting_a_missing_product_returns_not_found(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', 999999))
            ->assertNotFound();
    }
}
