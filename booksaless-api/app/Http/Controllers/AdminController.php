<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * AdminController
 *
 * Controller khusus untuk kebutuhan halaman Admin.
 * Semua method di sini dilindungi middleware 'auth:api' + 'role:admin'
 * sehingga tidak bisa diakses user biasa.
 */
class AdminController extends Controller
{
    /**
     * Ambil semua user yang terdaftar
     * GET /api/admin/users
     *
     * Hanya menampilkan kolom yang aman (tidak termasuk password).
     * Diurutkan dari yang terbaru daftar.
     */
    public function users()
    {
        // select() = pilih kolom mana saja yang dikembalikan ke React
        // Ini praktik keamanan — jangan kirim kolom 'password' ke frontend!
        $users = User::select('id', 'name', 'email', 'role', 'created_at')
                     ->latest()  // ORDER BY created_at DESC
                     ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar semua user',
            'total'   => $users->count(), // Bonus: kirim jumlah total user
            'data'    => $users
        ], 200);
    }

    /**
     * Ambil statistik untuk Dashboard Admin
     * GET /api/admin/stats
     */
    public function dashboardStats()
    {
        $totalBooks   = \App\Models\Book::count();
        $totalUsers   = \App\Models\User::count();
        $totalOrders  = \App\Models\Order::count();
        $totalIncome  = \App\Models\Order::where('status', 'confirmed')->sum('total_amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_books'  => $totalBooks,
                'total_users'  => $totalUsers,
                'total_orders' => $totalOrders,
                'total_income' => $totalIncome,
            ]
        ]);
    }
}
