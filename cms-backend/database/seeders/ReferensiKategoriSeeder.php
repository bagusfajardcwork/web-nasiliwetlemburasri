<?php

namespace Database\Seeders;

use App\Models\Referensi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferensiKategoriSeeder extends Seeder
{
    /**
     * Seed kategori produk (tabel referensi dengan jenis = 2) bertingkat.
     *
     * Struktur:
     * - Makanan (parent)  -> Menu Ayam (child)
     * - Minuman (parent)  -> Teh (child)
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->hapusKategoriLama();

            // Kategori utama (parent_id = null)
            $makanan = $this->upsertKategori([
                'slug' => 'makanan',
                'nama_referensi' => 'Makanan',
                'parent_id' => null,
                'urutan' => 1,
                'icon' => 'restaurant',
                'deskripsi' => 'Kategori utama untuk seluruh menu makanan.',
                'is_active' => true,
            ]);

            $minuman = $this->upsertKategori([
                'slug' => 'minuman',
                'nama_referensi' => 'Minuman',
                'parent_id' => null,
                'urutan' => 2,
                'icon' => 'local_cafe',
                'deskripsi' => 'Kategori utama untuk seluruh menu minuman.',
                'is_active' => true,
            ]);

            // Sub-kategori (parent_id = id kategori utama)
            $this->upsertKategori([
                'slug' => 'menu-ayam',
                'nama_referensi' => 'Menu Ayam',
                'parent_id' => $makanan->id,
                'urutan' => 1,
                'icon' => 'lunch_dining',
                'deskripsi' => 'Aneka olahan ayam: bakar, kalasan, goreng, dan penyet.',
                'is_active' => true,
            ]);

            $this->upsertKategori([
                'slug' => 'teh',
                'nama_referensi' => 'Teh',
                'parent_id' => $minuman->id,
                'urutan' => 1,
                'icon' => 'local_drink',
                'deskripsi' => 'Aneka minuman teh kemasan maupun seduhan.',
                'is_active' => true,
            ]);
        });
    }

    /**
     * Hapus data kategori produk lama (jenis = 2).
     *
     * produk.kategori_id memakai FK ON DELETE RESTRICT, jadi kalau sudah ada
     * produk yang mereferensikan kategori, penghapusan dilewati agar seeder
     * tetap aman dijalankan ulang (upsert di bawah akan memperbarui data).
     */
    private function hapusKategoriLama(): void
    {
        $adaProduk = DB::table('produk')
            ->whereNotNull('kategori_id')
            ->exists();

        if ($adaProduk) {
            $this->command?->warn(
                'ReferensiKategoriSeeder: hapus kategori lama dilewati karena sudah ada produk yang mereferensikan kategori (FK restrict).'
            );

            return;
        }

        Referensi::query()->where('jenis', 2)->delete();
    }

    /**
     * Insert / update satu kategori produk (jenis = 2).
     *
     * Pencarian memakai slug atau nama_referensi (keduanya unik) supaya
     * idempotent walau data lama belum punya slug.
     *
     * forceFill dipakai agar seeder tidak bergantung pada $fillable model
     * (kolom parent_id, slug, urutan, icon baru ditambahkan setelah tabel ada).
     */
    private function upsertKategori(array $data): Referensi
    {
        $kategori = Referensi::query()
            ->where('jenis', 2)
            ->where(function ($query) use ($data) {
                $query->where('slug', $data['slug'])
                    ->orWhere('nama_referensi', $data['nama_referensi']);
            })
            ->first();

        if (! $kategori) {
            $kategori = new Referensi(['jenis' => 2]);
        }

        $kategori->forceFill(array_merge($data, ['jenis' => 2]));
        $kategori->save();

        return $kategori;
    }
}
