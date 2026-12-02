<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Gelang Bunga Pastel',
                'slug' => 'gelang-bunga-pastel',
                'description' => 'Contoh deskripsi gelang manik-manik. Ganti dengan detail produk Anda.',
                'price' => 35000,
                'image_path' => null,
                'availability' => 'ready_stock',
                'stock_quantity' => 8,
                'preorder_note' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Kalung Manik Tanah',
                'slug' => 'kalung-manik-tanah',
                'description' => 'Contoh deskripsi kalung manik-manik. Ganti dengan detail produk Anda.',
                'price' => 55000,
                'image_path' => null,
                'availability' => 'ready_stock',
                'stock_quantity' => 4,
                'preorder_note' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Gelang Custom Warna Pilihan',
                'slug' => 'gelang-custom-warna-pilihan',
                'description' => 'Contoh gelang pesanan khusus. Pilihan warna dapat disesuaikan.',
                'price' => 40000,
                'image_path' => null,
                'availability' => 'preorder',
                'stock_quantity' => null,
                'preorder_note' => 'Perkiraan pengerjaan 5–7 hari (contoh, silakan ganti).',
                'is_active' => true,
            ],
            [
                'name' => 'Kalung Inisial',
                'slug' => 'kalung-inisial',
                'description' => 'Contoh kalung manik dengan inisial sesuai permintaan.',
                'price' => 65000,
                'image_path' => null,
                'availability' => 'preorder',
                'stock_quantity' => null,
                'preorder_note' => 'Perkiraan pengerjaan 7–10 hari (contoh, silakan ganti).',
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['slug' => $product['slug']], $product);
        }
    }
}
