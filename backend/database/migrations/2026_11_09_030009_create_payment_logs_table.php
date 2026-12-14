<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payment_logs')) {
            Schema::create('payment_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
                $table->string('midtrans_order_id')->index();
                $table->string('transaction_status')->nullable();
                $table->string('payment_type')->nullable();
                $table->string('fraud_status')->nullable();
                $table->unsignedBigInteger('gross_amount')->nullable();
                $table->boolean('signature_valid')->default(false);
                $table->json('payload')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_logs');
    }
};
