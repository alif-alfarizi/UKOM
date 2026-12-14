<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $cats = Category::pluck('id', 'slug')->toArray();
        $brands = Brand::pluck('id', 'name')->toArray();

        // 11 Produk Footwear (Sepatu Lari, Futsal, Basket)
        $products = [
            // ── Sepatu Lari ──────────────────────────────────────────
            [
                'name' => 'Nike Air Zoom Pegasus Runner',
                'category_slug' => 'sepatu-lari',
                'brand_name' => 'Nike',
                'price' => 1899000,
                'discount_price' => 1614000,
                'weight_gram' => 280,
                'gender' => 'unisex',
                'description' => 'Sepatu lari jarak jauh dengan bantalan Zoom Air ganda di tumit dan forefoot untuk pengembalian energi responsif di setiap langkah lari.',
                'material' => 'Engineered Mesh & React Foam',
                'technology' => 'Zoom Air Responsive Cushioning',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-air-zoom-pegasus-runner.jpg',
                'is_featured' => true,
                'is_new' => true,
                'sizes' => ['39', '40', '41', '42', '43', '44'],
                'colors' => ['Hitam / Putih', 'Volt / Biru'],
            ],
            [
                'name' => 'Adidas Ultraboost Light Carbon',
                'category_slug' => 'sepatu-lari',
                'brand_name' => 'Adidas',
                'price' => 2499000,
                'discount_price' => 2199000,
                'weight_gram' => 295,
                'gender' => 'pria',
                'description' => 'Sepatu lari harian ultra-ringan dengan bahan midsole Light BOOST yang memberikan kenyamanan maksimal dan traksi ban Continental.',
                'material' => 'Primeknit+ Upper & Light BOOST',
                'technology' => 'Continental Better Rubber Outsole',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/adidas-ultraboost-light-carbon.jpg',
                'is_featured' => true,
                'is_new' => false,
                'sizes' => ['40', '41', '42', '43', '44'],
                'colors' => ['Core Black', 'Cloud White'],
            ],
            [
                'name' => 'Puma Velocity Nitro Elite',
                'category_slug' => 'sepatu-lari',
                'brand_name' => 'Puma',
                'price' => 1499000,
                'discount_price' => 1299000,
                'weight_gram' => 260,
                'gender' => 'unisex',
                'description' => 'Busa NITRO berisi gas nitrogen menghadirkan bantalan empuk super ringan dengan daya pantul optimal untuk tempo run harian.',
                'material' => 'Mono-Mesh Upper & Nitro Foam',
                'technology' => 'PUMAGRIP Durable Rubber',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/puma-velocity-nitro-elite.jpg',
                'is_featured' => false,
                'is_new' => false,
                'sizes' => ['39', '40', '41', '42', '43'],
                'colors' => ['Lime Green / Black'],
            ],

            // ── Sepatu Futsal ────────────────────────────────────────
            [
                'name' => 'Specs Lightspeed Reborn In',
                'category_slug' => 'sepatu-futsal',
                'brand_name' => 'Specs',
                'price' => 599000,
                'discount_price' => 509000,
                'weight_gram' => 230,
                'gender' => 'pria',
                'description' => 'Sepatu futsal indoor favorit pemain pro Indonesia dengan upper sintetis mikro dan sol karet non-marking berdaya cengkeram tinggi.',
                'material' => 'Synthetics Leather & EVA Midsole',
                'technology' => 'Zero-G Traction Outsole',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/specs-lightspeed-reborn-in.jpg',
                'is_featured' => true,
                'is_new' => true,
                'sizes' => ['38', '39', '40', '41', '42', '43'],
                'colors' => ['Super White / Gold', 'Electric Blue'],
            ],
            [
                'name' => 'Ortuseight Catalyst Legion V4 In',
                'category_slug' => 'sepatu-futsal',
                'brand_name' => 'Ortuseight',
                'price' => 549000,
                'discount_price' => null,
                'weight_gram' => 220,
                'gender' => 'pria',
                'description' => 'Konstruksi QuickFit menyesuaikan bentuk kaki seketika dan sol CumulusFoam meredam benturan di lantai vinyl.',
                'material' => 'PU Synthetic & CumulusFoam',
                'technology' => 'OrtShox & OrtCurve Grip',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/ortuseight-catalyst-legion-v4-in.jpg',
                'is_featured' => true,
                'is_new' => true,
                'sizes' => ['39', '40', '41', '42', '43'],
                'colors' => ['Cyan / Silver', 'Matte Black'],
            ],
            [
                'name' => 'Nike React Phantom Luna Pro In',
                'category_slug' => 'sepatu-futsal',
                'brand_name' => 'Nike',
                'price' => 1299000,
                'discount_price' => 1104000,
                'weight_gram' => 245,
                'gender' => 'unisex',
                'description' => 'Pola sentuhan bola timbul pada upper Flyknit dan bantalan busa Nike React kenyal untuk kontrol penuh di lapangan futsal indoor.',
                'material' => 'Flyknit Upper & React Cushion',
                'technology' => 'Generative Texture Vamp',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-react-phantom-luna-pro-in.jpg',
                'is_featured' => false,
                'is_new' => false,
                'sizes' => ['40', '41', '42', '43', '44'],
                'colors' => ['Bright Crimson / White'],
            ],
            [
                'name' => 'Mizuno Sala Classic TF',
                'category_slug' => 'sepatu-futsal',
                'brand_name' => 'Mizuno',
                'price' => 899000,
                'discount_price' => null,
                'weight_gram' => 270,
                'gender' => 'pria',
                'description' => 'Sepatu turf rumput sintetis dengan kulit sintetis lembut dan toe bumper pelindung ujung jari kaki saat melakukan tendangan congkel.',
                'material' => 'Soft Synthetic & Rubber Studs',
                'technology' => 'Reinforced Toe Cap',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/mizuno-sala-classic-tf.jpg',
                'is_featured' => false,
                'is_new' => false,
                'sizes' => ['39', '40', '41', '42', '43'],
                'colors' => ['White / Reflex Blue'],
            ],

            // ── Sepatu Basket ────────────────────────────────────────
            [
                'name' => 'Nike LeBron Witness 8 Ep',
                'category_slug' => 'sepatu-basket',
                'brand_name' => 'Nike',
                'price' => 1599000,
                'discount_price' => 1359000,
                'weight_gram' => 390,
                'gender' => 'unisex',
                'description' => 'Unit Max Air dengan profil ramping di bagian midsole berpadu dengan busa pembungkus untuk bantalan saat mendarat dari rebound.',
                'material' => 'Breathable Mesh & Max Air Unit',
                'technology' => 'Full-Length Herringbone Grip',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-lebron-witness-8-ep.jpg',
                'is_featured' => true,
                'is_new' => false,
                'sizes' => ['41', '42', '43', '44', '45'],
                'colors' => ['Lakers Purple / Gold', 'Triple Black'],
            ],
            [
                'name' => 'Puma MB.03 Melo Rare',
                'category_slug' => 'sepatu-basket',
                'brand_name' => 'Puma',
                'price' => 2099000,
                'discount_price' => null,
                'weight_gram' => 410,
                'gender' => 'pria',
                'description' => 'Sepatu khas LaMelo Ball dengan grafis slime luar angkasa dan bantalan Nitro Foam responsif untuk cut eksplosif.',
                'material' => 'Engineered Woven Mesh & Nitro',
                'technology' => 'High-Abrasion Non-Slip Rubber',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/puma-mb03-melo-rare.jpg',
                'is_featured' => true,
                'is_new' => true,
                'sizes' => ['40', '41', '42', '43', '44'],
                'colors' => ['Toxic Alien Green'],
            ],
            [
                'name' => 'Under Armour Curry 11 Championship',
                'category_slug' => 'sepatu-basket',
                'brand_name' => 'Under Armour',
                'price' => 2399000,
                'discount_price' => 1999000,
                'weight_gram' => 365,
                'gender' => 'pria',
                'description' => 'Bantalan ganda UA Flow tanpa karet luar menghasilkan cengkeraman tak tertandingi di lantai hardwood.',
                'material' => 'UA Warp Upper & Dual-Density Flow',
                'technology' => 'Rubberless UA Flow Traction',
                'image_url' => 'http://127.0.0.1:8000/images/products/catalog/under-armour-curry-11-championship.jpg',
                'is_featured' => false,
                'is_new' => true,
                'sizes' => ['41', '42', '43', '44'],
                'colors' => ['White / Metallic Gold'],
            ],

            // ── Sepatu Sepak Bola ──────────────────────────────────
            ['name' => 'Nike Mercurial Vapor 16 Elite FG', 'category_slug' => 'sepatu-sepak-bola', 'brand_name' => 'Nike', 'price' => 3299000, 'discount_price' => 2799000, 'weight_gram' => 210, 'gender' => 'unisex', 'description' => 'Sepatu bola speed boot untuk lapangan rumput alami. Data awal; harga, stok, dan spesifikasi perlu diverifikasi.', 'material' => 'Vaporposite Synthetic', 'technology' => 'Split Chevron Stud Plate', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-mercurial-vapor-16-elite-fg.jpg', 'is_featured' => true, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['Volt / Black']],
            ['name' => 'Adidas Predator Elite FG', 'category_slug' => 'sepatu-sepak-bola', 'brand_name' => 'Adidas', 'price' => 3499000, 'discount_price' => null, 'weight_gram' => 245, 'gender' => 'unisex', 'description' => 'Sepatu bola kontrol dengan upper grip tekstur dan stud firm ground. Data awal; spesifikasi perlu verifikasi.', 'material' => 'HybridTouch Synthetic', 'technology' => 'Controlstrike Grip Zone', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/adidas-predator-elite-fg.jpg', 'is_featured' => true, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['Solar Red / Black']],
            ['name' => 'Puma Ultra Ultimate FG/AG', 'category_slug' => 'sepatu-sepak-bola', 'brand_name' => 'Puma', 'price' => 2899000, 'discount_price' => 2599000, 'weight_gram' => 220, 'gender' => 'unisex', 'description' => 'Sepatu sepak bola ringan untuk akselerasi cepat di rumput alami atau sintetis. Data awal yang perlu diverifikasi.', 'material' => 'Ultraweave Upper', 'technology' => 'PWRTAPE Support', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/puma-ultra-ultimate-fgag.jpg', 'is_featured' => false, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43'], 'colors' => ['Sun Stream / Silver']],

            // ── Sepatu Futsal tambahan ─────────────────────────────
            ['name' => 'Adidas Top Sala Competition IN', 'category_slug' => 'sepatu-futsal', 'brand_name' => 'Adidas', 'price' => 1499000, 'discount_price' => 1299000, 'weight_gram' => 260, 'gender' => 'unisex', 'description' => 'Sepatu futsal indoor untuk kontrol bola presisi dan pergerakan cepat. Data awal dan perlu konfirmasi spesifikasi.', 'material' => 'Synthetic Leather', 'technology' => 'Rubber Indoor Outsole', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/adidas-top-sala-competition-in.jpg', 'is_featured' => false, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43'], 'colors' => ['Cloud White / Green']],
            ['name' => 'Mizuno Morelia IN Neo', 'category_slug' => 'sepatu-futsal', 'brand_name' => 'Mizuno', 'price' => 1899000, 'discount_price' => null, 'weight_gram' => 250, 'gender' => 'pria', 'description' => 'Sepatu futsal premium dengan sentuhan kulit lembut dan outsole indoor responsif. Data awal.', 'material' => 'K-Leather & Synthetic', 'technology' => 'Enerzy Midsole', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/mizuno-morelia-in-neo.jpg', 'is_featured' => true, 'is_new' => false, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['White / Red']],
            ['name' => 'Puma Truco IV Indoor', 'category_slug' => 'sepatu-futsal', 'brand_name' => 'Puma', 'price' => 799000, 'discount_price' => 699000, 'weight_gram' => 275, 'gender' => 'unisex', 'description' => 'Sepatu futsal indoor serbaguna dengan sol karet non-marking. Data awal dan belum diverifikasi.', 'material' => 'Soft Synthetic Upper', 'technology' => 'Non-Marking Gum Rubber', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/puma-truco-iv-indoor.jpg', 'is_featured' => false, 'is_new' => false, 'sizes' => ['38', '39', '40', '41', '42', '43'], 'colors' => ['Black / Silver']],

            // ── Sepatu Lari tambahan ──────────────────────────────
            ['name' => 'New Balance Fresh Foam X 1080v14', 'category_slug' => 'sepatu-lari', 'brand_name' => 'New Balance', 'price' => 2599000, 'discount_price' => 2299000, 'weight_gram' => 284, 'gender' => 'unisex', 'description' => 'Sepatu lari harian dengan Fresh Foam empuk untuk lari jarak jauh. Data awal; harga dan stok ilustratif.', 'material' => 'Engineered Mesh', 'technology' => 'Fresh Foam X Cushioning', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/new-balance-fresh-foam-x-1080v14.jpg', 'is_featured' => true, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['Grey / Navy']],
            ['name' => 'Asics Gel-Nimbus 27', 'category_slug' => 'sepatu-lari', 'brand_name' => 'Asics', 'price' => 2899000, 'discount_price' => null, 'weight_gram' => 295, 'gender' => 'unisex', 'description' => 'Sepatu lari empuk untuk penggunaan harian dan recovery run. Data awal yang perlu konfirmasi retail.', 'material' => 'Engineered Knit', 'technology' => 'FF Blast Plus ECO', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/asics-gel-nimbus-27.jpg', 'is_featured' => false, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['Midnight / White']],
            ['name' => 'Nike Pegasus 41', 'category_slug' => 'sepatu-lari', 'brand_name' => 'Nike', 'price' => 2199000, 'discount_price' => 1899000, 'weight_gram' => 270, 'gender' => 'unisex', 'description' => 'Sepatu lari serbaguna untuk latihan harian dan tempo run. Data awal yang belum diverifikasi.', 'material' => 'Engineered Mesh', 'technology' => 'ReactX & Air Zoom', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-pegasus-41.jpg', 'is_featured' => true, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['Obsidian / Volt']],

            // ── Sepatu Basket tambahan ────────────────────────────
            ['name' => 'Adidas Dame 9', 'category_slug' => 'sepatu-basket', 'brand_name' => 'Adidas', 'price' => 1699000, 'discount_price' => 1499000, 'weight_gram' => 380, 'gender' => 'pria', 'description' => 'Sepatu basket dengan Lightstrike dan traksi multidirectional. Data awal; detail dan ketersediaan perlu diverifikasi.', 'material' => 'Textile Upper', 'technology' => 'Lightstrike Cushioning', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/adidas-dame-9.jpg', 'is_featured' => false, 'is_new' => true, 'sizes' => ['40', '41', '42', '43', '44', '45'], 'colors' => ['Royal Blue / Silver']],
            ['name' => 'Nike Giannis Immortality 3', 'category_slug' => 'sepatu-basket', 'brand_name' => 'Nike', 'price' => 1299000, 'discount_percent' => 0, 'discount_price' => 1099000, 'weight_gram' => 400, 'gender' => 'pria', 'description' => 'Sepatu basket serbaguna untuk pemain yang membutuhkan stabilitas dan grip. Data awal ilustratif.', 'material' => 'Mesh & Synthetic', 'technology' => 'Soft Foam Midsole', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-giannis-immortality-3.jpg', 'is_featured' => false, 'is_new' => true, 'sizes' => ['40', '41', '42', '43', '44', '45'], 'colors' => ['Black / Volt']],
            ['name' => 'New Balance Two WXY V5', 'category_slug' => 'sepatu-basket', 'brand_name' => 'New Balance', 'price' => 2199000, 'discount_price' => null, 'weight_gram' => 390, 'gender' => 'pria', 'description' => 'Sepatu basket responsif dengan kombinasi FuelCell dan stabilitas tinggi. Data awal dan perlu verifikasi.', 'material' => 'Engineered Mesh', 'technology' => 'FuelCell Cushioning', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/new-balance-two-wxy-v5.jpg', 'is_featured' => true, 'is_new' => false, 'sizes' => ['40', '41', '42', '43', '44'], 'colors' => ['White / Orange']],

            // ── Sepatu Casual tambahan ──────────────────────────
            ['name' => 'Nike Air Force 1 07', 'category_slug' => 'sepatu-casual', 'brand_name' => 'Nike', 'price' => 1999000, 'discount_price' => 1799000, 'weight_gram' => 350, 'gender' => 'unisex', 'description' => 'Sepatu casual ikonik dengan desain klasik untuk penggunaan sehari-hari.', 'material' => 'Leather & Synthetic', 'technology' => 'Air Cushioning', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/nike-metcon-9.jpg', 'is_featured' => true, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['White / White']],
            ['name' => 'Adidas Campus 00s', 'category_slug' => 'sepatu-casual', 'brand_name' => 'Adidas', 'price' => 1899000, 'discount_price' => null, 'weight_gram' => 340, 'gender' => 'unisex', 'description' => 'Sepatu casual bergaya retro dengan siluet rendah dan kenyamanan harian.', 'material' => 'Suede & Textile', 'technology' => 'Comfort Insole', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/adidas-dropset-3-trainer.jpg', 'is_featured' => false, 'is_new' => true, 'sizes' => ['39', '40', '41', '42', '43'], 'colors' => ['Core Black / Grey']],
            ['name' => 'Puma Caven 2.0', 'category_slug' => 'sepatu-casual', 'brand_name' => 'Puma', 'price' => 1299000, 'discount_price' => 1099000, 'weight_gram' => 330, 'gender' => 'unisex', 'description' => 'Sepatu casual serbaguna dengan tampilan clean untuk aktivitas sehari-hari.', 'material' => 'Synthetic Leather', 'technology' => 'Soft Foam Insole', 'image_url' => 'http://127.0.0.1:8000/images/products/catalog/puma-fuse-30-training.jpg', 'is_featured' => false, 'is_new' => false, 'sizes' => ['39', '40', '41', '42', '43', '44'], 'colors' => ['White / Black']],
        ];

        foreach ($products as $p) {
            $catId = $cats[$p['category_slug']] ?? null;
            $brandId = $brands[$p['brand_name']] ?? null;
            $slug = Str::slug($p['name']);
            $sku = 'SPT-'.strtoupper(substr($p['category_slug'], 0, 3)).'-'.strtoupper(Str::slug($slug));
            $imageUrl = $p['image_url'] ?? ('https://placehold.co/600x600/0f172a/ffffff.png?text='.urlencode(substr($p['name'], 0, 20)));

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $catId,
                    'brand_id' => $brandId,
                    'name' => $p['name'],
                    'sku' => $sku,
                    'brand' => $p['brand_name'],
                    'price' => $p['price'],
                    'sale_price' => $p['discount_price'],
                    'discount_price' => $p['discount_price'],
                    'discount_percent' => $p['discount_price']
                        ? (int) round((($p['price'] - $p['discount_price']) / $p['price']) * 100)
                        : 0,
                    'image_url' => $imageUrl,
                    'rating' => 4.8,
                    'rating_avg' => 4.80,
                    'rating_count' => 25,
                    'review_count' => 25,
                    'sold_count' => 50,
                    'is_new' => $p['is_new'],
                    'is_featured' => $p['is_featured'],
                    'is_active' => true,
                    'sizes' => $p['sizes'],
                    'stock' => 50,
                    'field_type' => 'Standar Olahraga',
                    'colors' => implode(', ', $p['colors']),
                    'description' => $p['description'],
                    'material' => $p['material'],
                    'technology' => $p['technology'],
                    'weight' => $p['weight_gram'],
                    'weight_gram' => $p['weight_gram'],
                    'gender' => $p['gender'],
                ]
            );

            if (! $product->wasRecentlyCreated) {
                continue;
            }

            // Buat 2-3 Product Images
            for ($i = 1; $i <= 3; $i++) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_url' => $imageUrl,
                    'sort_order' => $i,
                ]);
            }

            // Buat Product Variants (kombinasi size dan color)
            foreach ($p['sizes'] as $size) {
                foreach ($p['colors'] as $color) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'size' => $size,
                        'color' => $color,
                        'sku' => $product->sku.'-'.Str::slug($size).'-'.Str::slug(substr($color, 0, 5)),
                        'price_override' => null,
                        'stock' => 10,
                    ]);
                }
            }
        }
    }
}
