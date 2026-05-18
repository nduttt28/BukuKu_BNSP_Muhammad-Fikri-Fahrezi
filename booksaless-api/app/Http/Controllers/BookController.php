<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    /**
     * Menampilkan semua buku.
     * Sekarang bisa menerima parameter search dari URL.
     * Contoh: GET /api/books?search=harry+potter
     */
    public function index(Request $request)
    {
        // Ambil nilai dari parameter URL ?search=...
        // Jika tidak ada parameter search, $search akan null
        $search = $request->query('search');

        // Mulai query dengan eager loading (ambil data author & genre sekalian)
        $query = Book::with(['author', 'genre']);

        // Kalau ada kata kunci search, tambahkan kondisi WHERE
        if ($search) {
            $query->where(function ($q) use ($search) {
                // Cari di kolom title ATAU description (case-insensitive)
                // LIKE '%kata%' artinya "mengandung kata tersebut di mana saja"
                $q->where('title', 'LIKE', '%' . $search . '%')
                  ->orWhere('description', 'LIKE', '%' . $search . '%')
                  // Bisa juga search berdasarkan nama genre (join relasi)
                  ->orWhereHas('genre', function ($gq) use ($search) {
                      $gq->where('name', 'LIKE', '%' . $search . '%');
                  })
                  // Search berdasarkan nama author
                  ->orWhereHas('author', function ($aq) use ($search) {
                      $aq->where('name', 'LIKE', '%' . $search . '%');
                  });
            });
        }

        // Jalankan query dan ambil hasilnya
        $books = $query->get();

        // Kalau tidak ada buku sama sekali
        if ($books->isEmpty()) {
            return response()->json([
                "success" => true,
                "message" => $search ? "Buku dengan kata kunci '$search' tidak ditemukan." : "Belum ada buku tersedia.",
                "data"    => []
            ], 200);
        }

        return response()->json([
            "success" => true,
            "message" => "Get all resources",
            "data"    => $books
        ], 200);
    }

    /**
     * Menyimpan buku baru ke database.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:100',
            'description' => 'required|string',
            'price'       => 'required|numeric',
            'stock'       => 'required|integer',
            'cover_photo' => 'required|image|mimes:jpeg,jpg,png|max:2048',
            'genre_id'    => 'required|exists:genres,id',
            'author_id'   => 'required|exists:authors,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()
            ], 422);
        }

        $image = $request->file('cover_photo');
        $image->store('books', 'public');

        $book = Book::create([
            'title'       => $request->title,
            'description' => $request->description,
            'price'       => $request->price,
            'stock'       => $request->stock,
            'cover_photo' => $image->hashName(),
            'genre_id'    => $request->genre_id,
            'author_id'   => $request->author_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Resource added successfully!',
            'data'    => $book
        ], 201);
    }

    /**
     * Menampilkan detail satu buku berdasarkan ID.
     */
    public function show(string $id)
    {
        // Tambahkan with() agar author dan genre ikut tampil di detail
        $book = Book::with(['author', 'genre'])->find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Resource not found!'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Get detail resource',
            'data'    => $book
        ], 200);
    }

    /**
     * Update data buku.
     */
    public function update(string $id, Request $request)
    {
        $book = Book::find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Resource not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:100',
            'description' => 'required|string',
            'price'       => 'required|numeric',
            'stock'       => 'required|integer',
            'cover_photo' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'genre_id'    => 'required|exists:genres,id',
            'author_id'   => 'required|exists:authors,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()
            ], 422);
        }

        $data = [
            'title'       => $request->title,
            'description' => $request->description,
            'price'       => $request->price,
            'stock'       => $request->stock,
            'genre_id'    => $request->genre_id,
            'author_id'   => $request->author_id,
        ];

        if ($request->hasFile('cover_photo')) {
            $image = $request->file('cover_photo');
            $image->store('books', 'public');

            if ($book->cover_photo) {
                Storage::disk('public')->delete('books/' . $book->cover_photo);
            }

            $data['cover_photo'] = $image->hashName();
        }

        $book->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Resource updated successfully!',
            'data'    => $book
        ], 200);
    }

    /**
     * Hapus buku dari database.
     */
    public function destroy(string $id)
    {
        $book = Book::find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Resource not found!'
            ], 404);
        }

        if ($book->cover_photo) {
            Storage::disk('public')->delete('books/' . $book->cover_photo);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Delete resource successfully',
        ]);
    }
}
