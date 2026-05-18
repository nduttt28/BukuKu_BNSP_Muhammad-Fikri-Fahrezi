<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\Author;
use App\Models\Genre;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $action = Genre::where('name', 'Action')->first()?->id;
        $romance = Genre::where('name', 'Romance')->first()?->id;
        $fantasy = Genre::where('name', 'Fantasy')->first()?->id;

        $radityaDika = Author::where('name', 'Raditya Dika')->first()?->id;
        $pidiBaiq = Author::where('name', 'Pidi Baiq')->first()?->id;
        $boyCandra = Author::where('name', 'Boy Candra')->first()?->id;
        $fiersaBesari = Author::where('name', 'Fiersa Besari')->first()?->id;
        $ekaKurniawan = Author::where('name', 'Eka Kurniawan')->first()?->id;

        $books = [
            [
                'title' => 'Koala Kumal',
                'description' => 'Kisah lucu tentang patah hati dan perjuangan bangkit kembali.',
                'price' => 75000,
                'stock' => 20,
                'cover_photo' => 'koala_kumal.jpg',
                'genre_id' => $romance,
                'author_id' => $radityaDika,
            ],
            [
                'title' => 'Dilan 1990',
                'description' => 'Pertemuan manis antara Dilan dan Milea di sekolah menengah di Bandung.',
                'price' => 89000,
                'stock' => 50,
                'cover_photo' => 'dilan_1990.jpg',
                'genre_id' => $romance,
                'author_id' => $pidiBaiq,
            ],
            [
                'title' => 'Garis Waktu',
                'description' => 'Perjalanan tentang menghapus luka dan merelakan masa lalu.',
                'price' => 70000,
                'stock' => 30,
                'cover_photo' => 'garis_waktu.jpg',
                'genre_id' => $romance,
                'author_id' => $fiersaBesari,
            ],
            [
                'title' => 'Cantik Itu Luka',
                'description' => 'Kisah tragis dan magis tentang sejarah dan kutukan keluarga.',
                'price' => 120000,
                'stock' => 10,
                'cover_photo' => 'cantik_itu_luka.jpg',
                'genre_id' => $fantasy,
                'author_id' => $ekaKurniawan,
            ],
            [
                'title' => 'Seperti Hujan yang Jatuh ke Bumi',
                'description' => 'Tentang mencintai dalam diam dan takut akan kehilangan persahabatan.',
                'price' => 65000,
                'stock' => 25,
                'cover_photo' => 'hujan_bumi.jpg',
                'genre_id' => $romance,
                'author_id' => $boyCandra,
            ],
        ];

        foreach ($books as $book) {
            Book::create($book);
        }
    }
}