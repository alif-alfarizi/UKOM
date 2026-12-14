<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Database\Seeders\BrandSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_active_categories_sorted(): void
    {
        Category::factory()->create(['name' => 'B', 'slug' => 'cat-b', 'sort_order' => 2, 'is_active' => true]);
        Category::factory()->create(['name' => 'A', 'slug' => 'cat-a', 'sort_order' => 1, 'is_active' => true]);
        Category::factory()->create(['name' => 'Inactive', 'slug' => 'cat-in', 'sort_order' => 0, 'is_active' => false]);

        $response = $this->getJson('/api/categories');
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('cat-a', $data[0]['slug']);
        $this->assertEquals('cat-b', $data[1]['slug']);
    }

    public function test_can_fetch_products_with_variants_and_images(): void
    {
        $category = Category::factory()->create(['slug' => 'sepatu-lari']);
        $brand = Brand::factory()->create(['name' => 'Nike']);

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Nike Pegasus 40',
            'slug' => 'nike-pegasus-40',
            'price' => 1500000,
            'discount_price' => 1200000,
            'sale_price' => 1200000,
            'is_active' => true,
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'image_url' => 'https://placehold.co/product.jpg',
            'sort_order' => 1,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => '42',
            'color' => 'Hitam',
            'stock' => 10,
        ]);

        // GET /api/products
        $listResponse = $this->getJson('/api/products');
        $listResponse->assertStatus(200);
        $this->assertCount(1, $listResponse->json('data'));

        // GET /api/products/{id}
        $detailByIdResponse = $this->getJson("/api/products/{$product->id}");
        $detailByIdResponse->assertStatus(200);
        $detailByIdResponse->assertJsonPath('data.slug', 'nike-pegasus-40');
        $detailByIdResponse->assertJsonPath('data.final_price', 1200000);
        $this->assertCount(1, $detailByIdResponse->json('data.images'));
        $this->assertCount(1, $detailByIdResponse->json('data.variants'));

        // GET /api/products/{slug}
        $detailBySlugResponse = $this->getJson('/api/products/nike-pegasus-40');
        $detailBySlugResponse->assertStatus(200);
        $detailBySlugResponse->assertJsonPath('data.name', 'Nike Pegasus 40');
    }

    public function test_featured_endpoint_returns_only_active_featured_products(): void
    {
        $featuredProduct = Product::factory()->create([
            'is_active' => true,
            'is_featured' => true,
        ]);
        Product::factory()->create([
            'is_active' => true,
            'is_featured' => false,
        ]);
        Product::factory()->create([
            'is_active' => false,
            'is_featured' => true,
        ]);

        $this->getJson('/api/products/featured')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $featuredProduct->id);
    }

    public function test_category_catalog_includes_non_featured_products(): void
    {
        $category = Category::factory()->create([
            'slug' => 'sepatu-lari',
        ]);
        $featuredProduct = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => true,
            'is_featured' => true,
        ]);
        $regularProduct = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $this->getJson('/api/products?category_slug=sepatu-lari&per_page=100')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $featuredProduct->id])
            ->assertJsonFragment(['id' => $regularProduct->id]);
    }

    public function test_seeded_footwear_catalog_has_five_categories_and_is_idempotent(): void
    {
        $this->seed([CategorySeeder::class, BrandSeeder::class, ProductSeeder::class]);

        foreach ([
            'sepatu-sepak-bola',
            'sepatu-futsal',
            'sepatu-lari',
            'sepatu-basket',
            'sepatu-casual',
        ] as $slug) {
            $this->assertDatabaseHas('categories', ['slug' => $slug, 'is_active' => true]);
        }

        $this->assertGreaterThanOrEqual(15, Product::count());
        $this->assertDatabaseHas('brands', ['name' => 'New Balance']);
        $this->assertDatabaseMissing('products', ['slug' => 'asics-gel-kayano-stability-30']);

        $products = Product::with('images')->get();
        $imagePaths = [];
        foreach ($products as $product) {
            $path = parse_url($product->image_url, PHP_URL_PATH);
            $this->assertStringStartsWith('/images/products/catalog/', $path);
            $this->assertFileExists(public_path(ltrim($path, '/')));
            $this->assertSame($path, parse_url($product->images->first()->image_url, PHP_URL_PATH));
            $imagePaths[] = $path;
        }
        $this->assertCount($products->count(), array_unique($imagePaths));

        $countAfterFirstSeed = Product::count();
        $this->seed(ProductSeeder::class);
        $this->assertSame($countAfterFirstSeed, Product::count());
        $this->assertDatabaseMissing('products', ['slug' => 'asics-gel-kayano-stability-30']);
        $this->getJson('/api/products/asics-gel-kayano-stability-30')->assertNotFound();

        $this->getJson('/api/products?per_page=100')
            ->assertOk()
            ->assertJsonCount(Product::active()->count(), 'data');

        $footballCategory = Category::where('slug', 'sepatu-sepak-bola')->firstOrFail();
        $this->getJson("/api/products/category/{$footballCategory->id}")
            ->assertOk()
            ->assertJsonFragment(['name' => 'Nike Mercurial Vapor 16 Elite FG']);

        $this->getJson('/api/products?category_slug=sepatu-casual&per_page=100')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Nike Air Force 1 07'])
            ->assertJsonFragment(['name' => 'Adidas Campus 00s'])
            ->assertJsonFragment(['name' => 'Puma Caven 2.0']);
    }

    public function test_storefront_filter_sort_search_and_detail_page_use_database_products(): void
    {
        $this->seed([CategorySeeder::class, BrandSeeder::class, ProductSeeder::class]);

        $response = $this->get('/store?q=Nike&brand=Nike&sort=price_asc');
        $response->assertOk()
            ->assertSee('Nike')
            ->assertSee('Harga terendah');

        $response = $this->get('/store?category=sepatu-sepak-bola');
        $response->assertOk()
            ->assertSee('Sepatu Sepak Bola')
            ->assertSee('Nike Mercurial Vapor 16 Elite FG');

        $product = Product::where('slug', 'nike-mercurial-vapor-16-elite-fg')->first();
        $this->assertNotNull($product);
        $this->get('/store/products/'.$product->slug)
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Pilih Ukuran')
            ->assertSee('Deskripsi Produk');
    }
}
