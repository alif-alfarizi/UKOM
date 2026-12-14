<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('snap_token')->nullable()->after('notes');
            $table->string('snap_redirect_url', 500)->nullable()->after('snap_token');
            $table->string('midtrans_order_id')->nullable()->unique()->after('snap_redirect_url');
            $table->string('midtrans_transaction_id')->nullable()->after('midtrans_order_id');
            $table->string('midtrans_payment_type')->nullable()->after('midtrans_transaction_id');
            $table->timestamp('paid_at')->nullable()->after('midtrans_payment_type');
            $table->timestamp('payment_expires_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'snap_token',
                'snap_redirect_url',
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_payment_type',
                'paid_at',
                'payment_expires_at',
            ]);
        });
    }
};
