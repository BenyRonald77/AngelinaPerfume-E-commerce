<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pembayaran bisa lewat Midtrans atau Xendit: catat gateway dan kode transaksinya (token Snap Midtrans) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway', 20)->nullable()->after('order_id');
            $table->string('gateway_ref')->nullable()->after('xendit_invoice_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['gateway', 'gateway_ref']);
        });
    }
};
