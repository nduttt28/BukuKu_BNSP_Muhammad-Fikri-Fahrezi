<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Membuat tabel ORDER_ITEMS (detail item pesanan)
 *
 * Tabel ini menyimpan SETIAP BUKU yang dipesan dalam satu order.
 * 
 * Agar harga tersimpan SAAT PEMBELIAN. Kalau harga buku berubah nanti,
 * riwayat transaksi tidak ikut berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            // FK ke tabel orders (ini item dari order mana)
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');

            // FK ke tabel books (buku apa yang dipesan)
            $table->foreignId('book_id')->constrained('books')->onDelete('cascade');

            // Berapa banyak buku ini dipesan
            $table->integer('quantity');

            // Harga satuan SAAT PEMBELIAN (snapshot harga)
            $table->decimal('price_per_item', 12, 2);

            // Subtotal = quantity × price_per_item (disimpan untuk kemudahan kalkulasi)
            $table->decimal('subtotal', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
