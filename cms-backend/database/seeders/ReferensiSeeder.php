<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferensiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'id' => 1,
                'jenis' => 0,
                'nama_referensi' => 'Aksi CRUD',
                'deskripsi' => 'Aksi dari pengguna seperti Create, Read, Update, Delete',
                'is_active' => 1,
            ],
            [
                'id' => 2,
                'jenis' => 1,
                'nama_referensi' => 'create',
                'deskripsi' => 'untuk aksi insert/input ke table',
                'is_active' => 1,
            ],
            [
                'id' => 3,
                'jenis' => 1,
                'nama_referensi' => 'read',
                'deskripsi' => 'untuk aksi melihat daftar pada modul',
                'is_active' => 1,
            ],
            [
                'id' => 4,
                'jenis' => 1,
                'nama_referensi' => 'update',
                'deskripsi' => 'untuk aksi memperbarui data',
                'is_active' => 1,
            ],
            [
                'id' => 5,
                'jenis' => 1,
                'nama_referensi' => 'delete',
                'deskripsi' => 'untuk aksi menghapus data',
                'is_active' => 1,
            ],
        ];

        foreach ($data as $item) {
            DB::table('referensi')->updateOrInsert(
                ['id' => $item['id']],
                $item
            );
        }
    }
}
```