<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const IMAGES = [
        'nike-air-zoom-pegasus-runner' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-air-zoom-pegasus-runner.jpg',
            'old' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80',
        ],
        'adidas-ultraboost-light-carbon' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/adidas-ultraboost-light-carbon.jpg',
            'old' => 'https://images.unsplash.com/photo-1556906781-9a412961c28c?auto=format&fit=crop&w=600&q=80',
        ],
        'puma-velocity-nitro-elite' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/puma-velocity-nitro-elite.jpg',
            'old' => 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?auto=format&fit=crop&w=600&q=80',
        ],
        'specs-lightspeed-reborn-in' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/specs-lightspeed-reborn-in.jpg',
            'old' => 'https://images.unsplash.com/photo-1511886929837-354d827aae26?auto=format&fit=crop&w=600&q=80',
        ],
        'ortuseight-catalyst-legion-v4-in' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/ortuseight-catalyst-legion-v4-in.jpg',
            'old' => 'https://images.unsplash.com/photo-1575537302964-96cd47c06b1b?auto=format&fit=crop&w=600&q=80',
        ],
        'nike-react-phantom-luna-pro-in' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-react-phantom-luna-pro-in.jpg',
            'old' => 'https://images.unsplash.com/photo-1560769629-975ec94e6a86?auto=format&fit=crop&w=600&q=80',
        ],
        'mizuno-sala-classic-tf' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/mizuno-sala-classic-tf.jpg',
            'old' => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=600&q=80',
        ],
        'nike-lebron-witness-8-ep' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-lebron-witness-8-ep.jpg',
            'old' => 'https://images.unsplash.com/photo-1552346154-21d32810aba3?auto=format&fit=crop&w=600&q=80',
        ],
        'puma-mb03-melo-rare' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/puma-mb03-melo-rare.jpg',
            'old' => 'https://images.unsplash.com/photo-1579338559194-a162d19bf842?auto=format&fit=crop&w=600&q=80',
        ],
        'under-armour-curry-11-championship' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/under-armour-curry-11-championship.jpg',
            'old' => 'https://images.unsplash.com/photo-1515955656352-a1fa3ffcd111?auto=format&fit=crop&w=600&q=80',
        ],
        'nike-mercurial-vapor-16-elite-fg' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-mercurial-vapor-16-elite-fg.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/nike-mercurial-vapor-16.jpg',
        ],
        'adidas-predator-elite-fg' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/adidas-predator-elite-fg.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/adidas-predator-elite.jpg',
        ],
        'puma-ultra-ultimate-fgag' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/puma-ultra-ultimate-fgag.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/puma-ultra-ultimate.jpg',
        ],
        'adidas-top-sala-competition-in' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/adidas-top-sala-competition-in.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/adidas-top-sala.jpg',
        ],
        'mizuno-morelia-in-neo' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/mizuno-morelia-in-neo.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/mizuno-morelia-in.jpg',
        ],
        'puma-truco-iv-indoor' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/puma-truco-iv-indoor.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/puma-truco-iv.jpg',
        ],
        'new-balance-fresh-foam-x-1080v14' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/new-balance-fresh-foam-x-1080v14.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/new-balance-1080v14.jpg',
        ],
        'asics-gel-nimbus-27' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/asics-gel-nimbus-27.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/asics-gel-nimbus-27.jpg',
        ],
        'nike-pegasus-41' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-pegasus-41.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/nike-pegasus-41.jpg',
        ],
        'adidas-dame-9' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/adidas-dame-9.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/adidas-dame-9.jpg',
        ],
        'nike-giannis-immortality-3' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-giannis-immortality-3.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/nike-giannis-immortality.jpg',
        ],
        'new-balance-two-wxy-v5' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/new-balance-two-wxy-v5.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/new-balance-two-wxy-v5.jpg',
        ],
        'nike-metcon-9' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/nike-metcon-9.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/nike-metcon-9.jpg',
        ],
        'adidas-dropset-3-trainer' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/adidas-dropset-3-trainer.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/adidas-dropset-3.jpg',
        ],
        'puma-fuse-30-training' => [
            'new' => 'http://127.0.0.1:8000/images/products/catalog/puma-fuse-30-training.jpg',
            'old' => 'http://127.0.0.1:8000/images/products/puma-fuse-3.jpg',
        ],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::IMAGES as $slug => $image) {
                $productId = DB::table('products')->where('slug', $slug)->value('id');
                if ($productId === null) {
                    continue;
                }

                DB::table('products')->where('id', $productId)->update(['image_url' => $image['new']]);
                DB::table('product_images')
                    ->where('product_id', $productId)
                    ->where('image_url', $image['old'])
                    ->update(['image_url' => $image['new']]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach (self::IMAGES as $slug => $image) {
                $productId = DB::table('products')->where('slug', $slug)->value('id');
                if ($productId === null) {
                    continue;
                }

                DB::table('products')
                    ->where('id', $productId)
                    ->where('image_url', $image['new'])
                    ->update(['image_url' => $image['old']]);
                DB::table('product_images')
                    ->where('product_id', $productId)
                    ->where('image_url', $image['new'])
                    ->update(['image_url' => $image['old']]);
            }
        });
    }
};
