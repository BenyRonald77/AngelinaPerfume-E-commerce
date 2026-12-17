<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QRIS dinamis NotivGo: nominal unik per pesanan (total dikurangi kode unik) dan gambar QR-nya,
 * plus catatan notifikasi uang masuk dari HP toko (event_id unik agar kiriman ulang tidak diproses dua kali).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedSmallInteger('unique_code')->default(0)->after('amount');
            $table->text('qris_payload')->nullable()->after('invoice_url');
            $table->longText('qris_png')->nullable()->after('qris_payload');
        });

        Schema::create('notivgo_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('app_name', 100)->nullable();
            $table->string('direction', 10)->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('result', 30);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notivgo_events');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['unique_code', 'qris_payload', 'qris_png']);
        });
    }
};
