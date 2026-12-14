<?php

namespace Database\Seeders;

use App\Models\Modul;
use Illuminate\Database\Seeder;

class ModulSeeder extends Seeder
{
    public function run(): void
    {
        // Modul yang tersedia di CMS.
        $moduls = [
            [
                'nama_modul' => 'users',
                'deskripsi' => 'Modul untuk mengelola data pengguna.',
            ],
            [
                'nama_modul' => 'roles',
                'deskripsi' => 'Modul untuk mengelola role.',
            ],
            [
                'nama_modul' => 'permissions',
                'deskripsi' => 'Modul untuk mengelola permission.',
            ],
            [
                'nama_modul' => 'modul',
                'deskripsi' => 'Modul untuk mengelola data modul.',
            ],
            [
                'nama_modul' => 'referensi',
                'deskripsi' => 'Modul untuk mengelola data referensi.',
            ],
            [
                'nama_modul' => 'produk',
                'deskripsi' => 'Modul untuk mengelola data produk dan kategori produk.',
            ],
        ];

        foreach ($moduls as $modul) {
            Modul::updateOrCreate(
                ['nama_modul' => $modul['nama_modul']],
                ['deskripsi' => $modul['deskripsi']]
            );
        }
    }
}
