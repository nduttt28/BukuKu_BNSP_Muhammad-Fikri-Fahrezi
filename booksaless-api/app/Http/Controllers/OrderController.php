<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Buat order baru — dipanggil saat user klik "Checkout"
     *
     * Request body dari React:
     * {
     *   "customer_name":    "Budi Santoso",
     *   "customer_address": "Jl. Mawar No. 5, Bandung",
     *   "customer_phone":   "08123456789",    // opsional
     *   "notes":            "Dikemas rapi",   // opsional
     *   "payment_method":   "cod",            // opsional, default 'cod'
     *   "items": [
     *     { "book_id": 1, "quantity": 2 },
     *     { "book_id": 5, "quantity": 1 }
     *   ]
     * }
     */
    public function store(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'customer_name'    => 'required|string|max:255',
            'customer_address' => 'required|string',
            'customer_phone'   => 'nullable|string|max:20',
            'notes'            => 'nullable|string',
            'payment_method'   => 'nullable|in:cod,transfer', // BARU: validasi metode bayar
            'items'            => 'required|array|min:1',
            'items.*.book_id'  => 'required|integer|exists:books,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid.',
                'errors'  => $validator->errors()
            ], 422);
        }

        // Cek stok semua buku terlebih dahulu sebelum proses
        foreach ($request->items as $item) {
            $book = Book::find($item['book_id']);
            if (!$book) {
                return response()->json([
                    'success' => false,
                    'message' => "Buku dengan ID {$item['book_id']} tidak ditemukan."
                ], 404);
            }
            if ($book->stock < $item['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => "Stok buku '{$book->title}' tidak cukup. Stok tersisa: {$book->stock}"
                ], 400);
            }
        }

        try {
            $order = DB::transaction(function () use ($request, $user) {

                $orderNumber = 'ORD-' . strtoupper(substr(uniqid(), -8));

                $totalAmount = 0;
                foreach ($request->items as $item) {
                    $book = Book::find($item['book_id']);
                    $totalAmount += $book->price * $item['quantity'];
                }

                // BARU: simpan payment_method dari request, default 'cod'
                $order = Order::create([
                    'order_number'     => $orderNumber,
                    'user_id'          => $user->id,
                    'customer_name'    => $request->customer_name,
                    'customer_address' => $request->customer_address,
                    'customer_phone'   => $request->customer_phone,
                    'total_amount'     => $totalAmount,
                    'status'           => 'pending',
                    'notes'            => $request->notes,
                    'payment_method'   => $request->payment_method ?? 'cod', // BARU
                    'payment_status'   => 'unpaid',                           // BARU: selalu unpaid saat pertama buat
                ]);

                foreach ($request->items as $item) {
                    $book = Book::find($item['book_id']);
                    $subtotal = $book->price * $item['quantity'];

                    OrderItem::create([
                        'order_id'       => $order->id,
                        'book_id'        => $book->id,
                        'quantity'       => $item['quantity'],
                        'price_per_item' => $book->price,
                        'subtotal'       => $subtotal,
                    ]);

                    $book->stock -= $item['quantity'];
                    $book->save();
                }

                return $order->load(['items.book', 'user']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat! Silakan lanjutkan via WhatsApp.',
                'data'    => $order
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pesanan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Tampilkan semua order — khusus Admin
     * GET /api/orders
     */
    public function index()
    {
        $orders = Order::with(['user', 'items.book'])
                       ->latest()
                       ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar semua pesanan',
            'data'    => $orders
        ], 200);
    }

    /**
     * Tampilkan detail satu order
     * GET /api/orders/{id}
     */
    public function show($id)
    {
        $user  = Auth::guard('api')->user();
        $order = Order::with(['items.book', 'user'])->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan.'
            ], 404);
        }

        if ($user->role !== 'admin' && $order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $order
        ], 200);
    }

    /**
     * Update status order — khusus Admin
     * PATCH /api/orders/{id}/status
     *
     * BARU: Jika status diubah ke 'confirmed', payment_status otomatis jadi 'paid'
     * Logika: Admin konfirmasi = berarti pembayaran COD sudah disepakati
     */
    public function updateStatus(Request $request, $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,confirmed,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()
            ], 422);
        }

        // BARU: Jika dikonfirmasi, tandai payment_status sebagai 'paid'
        // Karena COD = pembayaran terjadi saat konfirmasi pengiriman
        $updateData = ['status' => $request->status];
        if ($request->status === 'confirmed') {
            $updateData['payment_status'] = 'paid';
        } elseif ($request->status === 'cancelled') {
            $updateData['payment_status'] = 'unpaid';
        }

        $order->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan diperbarui.',
            'data'    => $order->load(['items.book', 'user'])
        ], 200);
    }

    /**
     * Tampilkan order milik user yang login
     * GET /api/my-orders
     */
    public function myOrders()
    {
        $user = Auth::guard('api')->user();

        $orders = Order::with(['items.book'])
                       ->where('user_id', $user->id)
                       ->latest()
                       ->get();

        return response()->json([
            'success' => true,
            'data'    => $orders
        ]);
    }
}
