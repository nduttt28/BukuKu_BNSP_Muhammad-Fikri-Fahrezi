<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Tambah kolom payment_method ke tabel orders
 *
 * Kolom ini mencatat metode pembayaran yang disepakati.
 * Untuk aplikasi ini, nilai defaultnya adalah 'cod' (Cash on Delivery /
 * Bayar di Tempat) karena pembayaran dilakukan saat buku dikirim.
 *
 * Cara jalankan:
 *   php artisan migrate
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Tambah kolom payment_method setelah kolom 'notes'
            // enum = hanya boleh berisi nilai yang ada di daftar
            // default 'cod' karena aplikasi ini hanya mendukung bayar di tempat
            $table->enum('payment_method', ['cod', 'transfer'])
                  ->default('cod')
                  ->after('notes')
                  ->comment('cod = Cash on Delivery (bayar saat buku diterima)');

            // Tambah kolom payment_status untuk mencatat apakah sudah dibayar
            // unpaid = belum bayar, paid = sudah bayar
            $table->enum('payment_status', ['unpaid', 'paid'])
                  ->default('unpaid')
                  ->after('payment_method')
                  ->comment('Status pembayaran: unpaid saat pesan, paid setelah konfirmasi admin');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_status']);
        });
    }
};
