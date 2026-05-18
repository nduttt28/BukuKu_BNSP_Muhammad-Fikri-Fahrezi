<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model OrderItem
 *
 * Merepresentasikan SATU BARIS item (satu jenis buku) dalam sebuah order.
 *
 * RELASI yang dimiliki model ini:
 *
 * 1. belongsTo Order → Item ini ada di order mana?
 * 2. belongsTo Book  → Item ini adalah buku apa?
 */
class OrderItem extends Model
{
    protected $table = 'order_items';

    protected $fillable = [
        'order_id',
        'book_id',
        'quantity',
        'price_per_item',
        'subtotal',
    ];

    /**
     * Relasi: Item ini ada di order mana?
     *
     * Cara baca: OrderItem BELONGS TO satu Order.
     * Gunakan: $item->order->order_number
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi: Item ini adalah buku apa?
     *
     * Cara baca: OrderItem BELONGS TO satu Book.
     * Gunakan: $item->book->title
     */
    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
