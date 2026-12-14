<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shipping_rates')) {
            Schema::create('shipping_rates', function (Blueprint $table) {
                $table->id();
                $table->string('courier'); // JNE, J&T, SiCepat, GrabExpress
                $table->string('service')->nullable(); // Regular, BEST, Instant
                $table->unsignedBigInteger('base_cost')->default(0);
                $table->unsignedBigInteger('cost_per_kg')->default(0);
                $table->string('etd_days')->nullable(); // misal "1-2 Hari"
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};
