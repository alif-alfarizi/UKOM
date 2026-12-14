<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand');
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->integer('discount_percent')->default(0);
            $table->string('image_url')->nullable();
            $table->float('rating')->default(0.0);
            $table->integer('review_count')->default(0);
            $table->integer('sold_count')->default(0);
            $table->boolean('is_new')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->json('sizes')->nullable();
            $table->integer('stock')->default(0);
            $table->string('field_type')->nullable();
            $table->string('colors')->nullable();
            $table->text('description')->nullable();
            $table->string('material')->nullable();
            $table->string('technology')->nullable();
            $table->integer('weight')->nullable(); // in grams
            $table->string('club_team')->nullable();
            $table->string('season')->nullable();
            $table->string('jersey_material')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
