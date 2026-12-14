<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('carts')) {
            Schema::create('carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('cart_items', function (Blueprint $table) {
            if (!Schema::hasColumn('cart_items', 'cart_id')) {
                // Buat nullable dulu agar kompatibel jika ada data lama, atau assign default
                $table->foreignId('cart_id')->nullable()->after('id')->constrained('carts')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('cart_items', 'product_variant_id')) {
                $table->foreignId('product_variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            }
            if (!Schema::hasColumn('cart_items', 'color')) {
                $table->string('color')->nullable()->after('size');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            if (Schema::hasColumn('cart_items', 'product_variant_id')) {
                $table->dropConstrainedForeignId('product_variant_id');
            }
            if (Schema::hasColumn('cart_items', 'cart_id')) {
                $table->dropConstrainedForeignId('cart_id');
            }
            if (Schema::hasColumn('cart_items', 'color')) {
                $table->dropColumn('color');
            }
        });

        Schema::dropIfExists('carts');
    }
};
