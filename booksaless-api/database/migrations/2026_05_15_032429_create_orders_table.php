<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Membuat tabel ORDERS (header pesanan)
 *
 * Tabel ini menyimpan SATU baris per pesanan/checkout.
 * 
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Nomor order unik, contoh: ORD-68255ABC
            $table->string('order_number')->unique();

            // FK ke tabel users (siapa yang pesan)
            // onDelete('cascade') = jika user dihapus, ordernya ikut terhapus
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Nama & alamat pengiriman (diisi user saat checkout)
            $table->string('customer_name');
            $table->text('customer_address');
            $table->string('customer_phone')->nullable(); // Opsional

            // Total harga seluruh pesanan
            $table->decimal('total_amount', 12, 2)->default(0);

            // Status pesanan:
            // pending   = sudah dibuat, menunggu konfirmasi admin via WA
            // confirmed = admin sudah konfirmasi
            // cancelled = dibatalkan
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])
                  ->default('pending');

            // Catatan tambahan dari user (opsional)
            $table->text('notes')->nullable();

            $table->timestamps(); // created_at dan updated_at otomatis
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
