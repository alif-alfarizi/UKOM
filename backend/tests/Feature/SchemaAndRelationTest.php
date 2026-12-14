<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAndRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_relations_and_is_admin_helper(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'USER']);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($customer->isAdmin());

        // Address relation
        Address::factory()->create([
            'user_id' => $customer->id,
            'is_default' => true,
        ]);
        $this->assertEquals(1, $customer->addresses()->count());

        // Cart relation
        $cart = Cart::create(['user_id' => $customer->id]);
        $this->assertEquals($cart->id, $customer->cart->id);
    }

    public function test_category_and_brand_relations(): void
    {
        $parent = Category::factory()->create(['name' => 'Alas Kaki', 'slug' => 'alas-kaki']);
        $child = Category::factory()->create([
            'parent_id' => $parent->id,
            'name' => 'Sepatu Lari',
            'slug' => 'sepatu-lari',
        ]);

        $this->assertEquals($parent->id, $child->parent->id);
        $this->assertTrue($parent->children->contains($child));

        $brand = Brand::factory()->create(['name' => 'Ortuseight', 'slug' => 'ortuseight']);
        $product = Product::factory()->create([
            'category_id' => $child->id,
            'brand_id' => $brand->id,
        ]);

        $this->assertEquals($brand->id, $product->brandRelation->id);
        $this->assertEquals($child->id, $product->categoryRelation->id);
        $this->assertTrue($brand->products->contains($product));
    }

    public function test_product_variants_images_and_final_price_accessor(): void
    {
        $product = Product::factory()->create([
            'price' => 500000,
            'discount_price' => 450000,
            'sale_price' => 450000,
        ]);

        // Accessor final_price
        $this->assertEquals(450000, $product->final_price);

        // Product images
        $image = ProductImage::create([
            'product_id' => $product->id,
            'image_url' => 'https://placehold.co/600x600',
            'sort_order' => 1,
        ]);
        $this->assertEquals(1, $product->images()->count());
        $this->assertEquals($product->id, $image->product->id);

        // Product variants
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => '42',
            'color' => 'Hitam',
            'stock' => 15,
        ]);
        $this->assertEquals(1, $product->variants()->count());
        $this->assertEquals($product->id, $variant->product->id);
    }

    public function test_order_number_generator_format_and_uniqueness(): void
    {
        $num1 = Order::generateOrderNumber();
        $this->assertMatchesRegularExpression('/^SPT-\d{8}-\d{3,}$/', $num1);

        // Buat pesanan dengan nomor tersebut
        $user = User::factory()->create();
        Order::factory()->create([
            'user_id' => $user->id,
            'order_number' => $num1,
        ]);

        // Generate nomor berikutnya harus berbeda dan increment
        $num2 = Order::generateOrderNumber();
        $this->assertNotEquals($num1, $num2);
        $this->assertMatchesRegularExpression('/^SPT-\d{8}-\d{3,}$/', $num2);

        // Cek bagian nomor urut
        $seq1 = (int) substr($num1, -3);
        $seq2 = (int) substr($num2, -3);
        $this->assertEquals($seq1 + 1, $seq2);
    }

    public function test_order_items_and_total_consistency(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 200000, 'discount_price' => null]);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'shipping_cost' => 15000,
            'subtotal' => 400000,
            'total' => 415000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 200000,
            'quantity' => 2,
            'subtotal' => 400000,
        ]);

        $order->load('items');
        $this->assertEquals(400000, $order->items->sum('subtotal'));
        $this->assertEquals($order->total, $order->subtotal + $order->shipping_cost);
    }

    public function test_cart_and_cart_items_relation(): void
    {
        $user = User::factory()->create();
        $cart = Cart::create(['user_id' => $user->id]);
        $product = Product::factory()->create(['price' => 300000, 'sale_price' => null, 'discount_price' => null]);

        $item = CartItem::create([
            'cart_id' => $cart->id,
            'user_id' => $user->id,
            'product_id' => $product->id,
            'size' => '42',
            'color' => 'Merah',
            'quantity' => 2,
        ]);

        $this->assertEquals(1, $cart->items()->count());
        $this->assertEquals(600000, $item->subtotal);
        $this->assertEquals($cart->id, $item->cart->id);
    }
}
