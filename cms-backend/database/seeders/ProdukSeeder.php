<?php

namespace Database\Seeders;

use App\Models\Produk;
use App\Models\ProdukVarian;
use App\Models\Referensi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProdukSeeder extends Seeder
{
    /**
     * Seed 12 produk F&B (harga rata 20.000, status aktif) + varian Teh Pucuk.
     *
     * Prasyarat: AdminUserSeeder, ReferensiKategoriSeeder, dan model
     * Produk / ProdukVarian sudah tersedia.
     */
    public function run(): void
    {
        // created_by / updated_by = user pertama (Administrator).
        $userId = User::query()->orderBy('id')->value('id');

        if (! $userId) {
            throw new RuntimeException(
                'ProdukSeeder: belum ada data user. Jalankan AdminUserSeeder terlebih dahulu.'
            );
        }

        // Lookup kategori_id berdasarkan SLUG (bukan hardcode id).
        $kategoriId = [
            'menu-ayam' => $this->kategoriIdBySlug('menu-ayam'),
            'teh' => $this->kategoriIdBySlug('teh'),
        ];

        $produks = $this->daftarProduk($kategoriId);

        DB::transaction(function () use ($produks, $userId) {
            foreach ($produks as $item) {
                Produk::query()->updateOrCreate(
                    ['nama_produk' => $item['nama_produk']],
                    [
                        'kategori_id' => $item['kategori_id'],
                        'harga' => 20000,
                        'harga_coret' => null,
                        'stok' => $item['stok'],
                        'berat' => $item['berat'],
                        'porsi' => $item['porsi'],
                        'waktu_persiapan' => $item['waktu_persiapan'],
                        'is_halal' => true,
                        'is_preorder' => $item['is_preorder'],
                        'is_rekomendasi' => $item['is_rekomendasi'],
                        'deskripsi' => $item['deskripsi'],
                        'gambar_utama' => null,
                        'status' => 'aktif',
                        'created_by' => $userId,
                        'updated_by' => $userId,
                    ]
                );
            }
        });

        $this->seedVarianTehPucuk();
    }

    /**
     * Lookup id kategori produk (referensi jenis = 2) berdasarkan slug.
     */
    private function kategoriIdBySlug(string $slug): int
    {
        $id = Referensi::query()
            ->where('jenis', 2)
            ->where('is_active', 1)
            ->where('slug', $slug)
            ->value('id');

        if (! $id) {
            throw new RuntimeException(
                "ProdukSeeder: kategori produk dengan slug '{$slug}' tidak ditemukan (referensi jenis = 2). Jalankan ReferensiKategoriSeeder terlebih dahulu."
            );
        }

        return (int) $id;
    }

    /**
     * Daftar 12 produk F&B sesuai spesifikasi.
     *
     * @param  array<string, int>  $kategoriId
     * @return array<int, array<string, mixed>>
     */
    private function daftarProduk(array $kategoriId): array
    {
        $menuAyam = $kategoriId['menu-ayam'];
        $teh = $kategoriId['teh'];

        return [
            // --- Ayam per porsi ---
            [
                'nama_produk' => 'Ayam Bakar',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi',
                'waktu_persiapan' => 15,
                'berat' => 250,
                'stok' => 50,
                'is_preorder' => false,
                'is_rekomendasi' => true,
                'deskripsi' => 'Ayam bakar bumbu kecap manis dengan aroma rempah yang harum. Disajikan hangat bersama sambal dan lalapan segar.',
            ],
            [
                'nama_produk' => 'Ayam Kalasan',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi',
                'waktu_persiapan' => 15,
                'berat' => 250,
                'stok' => 50,
                'is_preorder' => false,
                'is_rekomendasi' => true,
                'deskripsi' => 'Ayam kalasan empuk dengan bumbu khas Yogyakarta yang meresap sampai ke daging. Rasanya manis gurih dengan wangi ketumbar.',
            ],
            [
                'nama_produk' => 'Ayam Goreng',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi',
                'waktu_persiapan' => 10,
                'berat' => 250,
                'stok' => 60,
                'is_preorder' => false,
                'is_rekomendasi' => false,
                'deskripsi' => 'Ayam goreng renyah di luar dan tetap juicy di dalam, dibumbui racikan tradisional. Pas disantap bersama nasi hangat.',
            ],
            [
                'nama_produk' => 'Ayam Penyet',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi',
                'waktu_persiapan' => 8,
                'berat' => 250,
                'stok' => 60,
                'is_preorder' => false,
                'is_rekomendasi' => false,
                'deskripsi' => 'Ayam goreng berbumbu yang dipenyet bersama sambal terasi pedas. Pedasnya nendang dengan gurih yang pas.',
            ],

            // --- Ayam komplit (dengan nasi + lalapan) ---
            [
                'nama_produk' => 'Ayam Bakar Komplit',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi komplit',
                'waktu_persiapan' => 20,
                'berat' => 400,
                'stok' => 40,
                'is_preorder' => false,
                'is_rekomendasi' => true,
                'deskripsi' => 'Ayam bakar bumbu kecap dengan nasi hangat, lalapan segar, dan sambal terasi dalam satu porsi. Lengkap dan mengenyangkan.',
            ],
            [
                'nama_produk' => 'Ayam Kalasan Komplit',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi komplit',
                'waktu_persiapan' => 20,
                'berat' => 400,
                'stok' => 40,
                'is_preorder' => false,
                'is_rekomendasi' => false,
                'deskripsi' => 'Ayam kalasan manis gurih dalam satu porsi lengkap dengan nasi, lalapan, dan sambal. Favorit untuk makan siang.',
            ],
            [
                'nama_produk' => 'Ayam Goreng Komplit',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi komplit',
                'waktu_persiapan' => 15,
                'berat' => 400,
                'stok' => 40,
                'is_preorder' => false,
                'is_rekomendasi' => false,
                'deskripsi' => 'Ayam goreng renyah disajikan bersama nasi hangat, lalapan, dan sambal terasi. Perpaduan klasik yang selalu pas.',
            ],
            [
                'nama_produk' => 'Ayam Penyet Komplit',
                'kategori_id' => $menuAyam,
                'porsi' => '1 porsi komplit',
                'waktu_persiapan' => 12,
                'berat' => 400,
                'stok' => 40,
                'is_preorder' => false,
                'is_rekomendasi' => false,
                'deskripsi' => 'Ayam penyet dengan sambal bawang pedas, nasi hangat, dan lalapan segar. Wajib coba untuk pencinta pedas.',
            ],

            // --- Ayam 1 ekor (preorder) ---
            [
                'nama_produk' => 'Ayam Bakar 1 Ekor',
                'kategori_id' => $menuAyam,
                'porsi' => '1 ekor (4-6 org)',
                'waktu_persiapan' => 45,
                'berat' => 1200,
                'stok' => 10,
                'is_preorder' => true,
                'is_rekomendasi' => false,
                'deskripsi' => 'Satu ekor ayam bakar bumbu kecap untuk dinikmati bersama keluarga. Dipanggang perlahan hingga matang merata, cukup untuk 4-6 orang.',
            ],
            [
                'nama_produk' => 'Ayam Kalasan 1 Ekor',
                'kategori_id' => $menuAyam,
                'porsi' => '1 ekor (4-6 org)',
                'waktu_persiapan' => 45,
                'berat' => 1200,
                'stok' => 10,
                'is_preorder' => true,
                'is_rekomendasi' => false,
                'deskripsi' => 'Satu ekor ayam kalasan dengan bumbu manis gurih khas Yogyakarta. Cocok untuk acara kumpul keluarga 4-6 orang.',
            ],
            [
                'nama_produk' => 'Ayam Goreng 1 Ekor',
                'kategori_id' => $menuAyam,
                'porsi' => '1 ekor (4-6 org)',
                'waktu_persiapan' => 40,
                'berat' => 1200,
                'stok' => 10,
                'is_preorder' => true,
                'is_rekomendasi' => false,
                'deskripsi' => 'Satu ekor ayam goreng bumbu racik yang renyah dan gurih. Ideal untuk santapan bersama 4-6 orang.',
            ],

            // --- Minuman ---
            [
                'nama_produk' => 'Teh Pucuk',
                'kategori_id' => $teh,
                'porsi' => '1 botol 350ml',
                'waktu_persiapan' => 1,
                'berat' => 350,
                'stok' => 100,
                'is_preorder' => false,
                'is_rekomendasi' => false,
                'deskripsi' => 'Teh melati dalam kemasan botol 350ml, manisnya pas dan segar disajikan dingin. Pendamping tepat untuk menu ayam.',
            ],
        ];
    }

    /**
     * Bonus: 2 varian untuk "Teh Pucuk" agar UI varian teruji.
     */
    private function seedVarianTehPucuk(): void
    {
        $tehPucuk = Produk::query()->where('nama_produk', 'Teh Pucuk')->first();

        if (! $tehPucuk) {
            return;
        }

        $varian = [
            [
                'nama_varian' => 'Regular',
                'harga_tambahan' => 0,
                'stok' => 60,
                'keterangan' => 'Ukuran standar 350ml.',
                'urutan' => 1,
            ],
            [
                'nama_varian' => 'Jumbo',
                'harga_tambahan' => 3000,
                'stok' => 40,
                'keterangan' => 'Ukuran jumbo, lebih puas.',
                'urutan' => 2,
            ],
        ];

        foreach ($varian as $item) {
            ProdukVarian::query()->updateOrCreate(
                [
                    'produk_id' => $tehPucuk->id,
                    'nama_varian' => $item['nama_varian'],
                ],
                [
                    'sku_varian' => null,
                    'harga_tambahan' => $item['harga_tambahan'],
                    'stok' => $item['stok'],
                    'keterangan' => $item['keterangan'],
                    'urutan' => $item['urutan'],
                    'is_active' => true,
                ]
            );
        }
    }
}
