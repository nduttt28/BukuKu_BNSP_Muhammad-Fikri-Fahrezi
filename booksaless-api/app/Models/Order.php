<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Order
 *
 * Merepresentasikan satu transaksi checkout dari user.
 *
 * KOLOM BARU yang ditambahkan:
 * - payment_method : 'cod' (default) | 'transfer'
 * - payment_status : 'unpaid' (default) | 'paid'
 *
 * RELASI:
 * 1. belongsTo User    → Order ini milik siapa?
 * 2. hasMany OrderItem → Order ini berisi buku-buku apa saja?
 */
class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_address',
        'customer_phone',
        'total_amount',
        'status',
        'notes',
        'payment_method',   //  metode pembayaran (cod / transfer)
        'payment_status',   // status bayar (unpaid / paid)
    ];

    /**
     * Relasi: Order ini dibuat oleh siapa?
     * Gunakan: $order->user->name
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi: Order ini berisi item apa saja?
     * Gunakan: $order->items
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
