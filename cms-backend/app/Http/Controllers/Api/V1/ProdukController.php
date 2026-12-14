<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produk\StoreProdukGambarRequest;
use App\Http\Requests\Produk\StoreProdukRequest;
use App\Http\Requests\Produk\StoreVarianRequest;
use App\Http\Requests\Produk\UpdateProdukRequest;
use App\Http\Requests\Produk\UpdateVarianRequest;
use App\Http\Resources\ProdukGambarResource;
use App\Http\Resources\ProdukResource;
use App\Http\Resources\ProdukVarianResource;
use App\Models\Produk;
use App\Models\Referensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ProdukController extends Controller
{
    /** Disk penyimpanan gambar produk (storage/app/public). */
    private const DISK = 'public';

    /**
     * Daftar produk: search + filter kategori (termasuk sub-kategori) + filter status + pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'kategori_id' => [
                'nullable',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],
            'status' => ['nullable', Rule::in(Produk::STATUSES)],
        ]);

        $perPage = $validated['perPage'] ?? 10;

        $produk = Produk::query()
            ->with(['kategori', 'gambar', 'varian'])
            ->when($validated['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama_produk', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($validated['kategori_id'] ?? null, function ($query, int $kategoriId) {
                $query->whereIn('kategori_id', $this->kategoriIdsDenganAnak($kategoriId));
            })
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil diambil.',
            'data' => ProdukResource::collection($produk->items()),
            'pagination' => [
                'currentPage' => $produk->currentPage(),
                'perPage' => $produk->perPage(),
                'total' => $produk->total(),
                'totalPages' => $produk->lastPage(),
            ],
        ]);
    }

    /**
     * Simpan produk baru (produk + gambar utama + gambar detail + varian dalam satu transaksi).
     */
    public function store(StoreProdukRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;
        $fileBaru = [];

        try {
            $produk = DB::transaction(function () use ($request, $validated, $userId, &$fileBaru) {
                $data = $this->dataProdukDariValidasi($validated);
                $data['created_by'] = $userId;
                $data['updated_by'] = $userId;

                if ($request->hasFile('gambar_utama')) {
                    $data['gambar_utama'] = $this->simpanGambar($request->file('gambar_utama'), $fileBaru);
                }

                $produk = Produk::query()->create($data);

                $this->simpanGambarDetail($produk, (array) $request->file('gambar_detail', []), $fileBaru);
                $this->simpanVarianBaru($produk, $validated['varian'] ?? []);

                return $produk;
            });
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan produk.', ['error' => $e->getMessage()]);
            $this->hapusFile($fileBaru);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan produk.',
                'data' => null,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data' => new ProdukResource($produk->fresh(['kategori', 'gambar', 'varian'])),
        ], 201);
    }

    /**
     * Detail produk (dengan gambar + varian).
     */
    public function show(int $id): JsonResponse
    {
        $produk = Produk::query()
            ->with(['kategori', 'gambar', 'varian', 'creator', 'updater'])
            ->find($id);

        if (! $produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail produk berhasil diambil.',
            'data' => new ProdukResource($produk),
        ]);
    }

    /**
     * Update produk (parsial). Jika gambar_utama diganti, file lama dihapus.
     * gambar_detail[] yang dikirim akan ditambahkan; hapus per gambar lewat endpoint khusus.
     * Jika `varian` dikirim, daftar varian disinkronkan dengan payload.
     */
    public function update(UpdateProdukRequest $request, int $id): JsonResponse
    {
        $produk = Produk::query()->find($id);

        if (! $produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $validated = $request->validated();
        $userId = $request->user()?->id;
        $fileBaru = [];
        $fileLama = [];

        try {
            DB::transaction(function () use ($request, $validated, $userId, $produk, &$fileBaru, &$fileLama) {
                $data = $this->dataProdukDariValidasi($validated, hanyaYangDikirim: true);
                $data['updated_by'] = $userId;

                // SKU kosong = pakai SKU lama (jangan di-generate ulang saat update).
                if (array_key_exists('sku', $data) && blank($data['sku'])) {
                    unset($data['sku']);
                }

                if ($request->hasFile('gambar_utama')) {
                    $data['gambar_utama'] = $this->simpanGambar($request->file('gambar_utama'), $fileBaru);

                    if ($produk->gambar_utama) {
                        $fileLama[] = $produk->gambar_utama;
                    }
                }

                $produk->update($data);

                $this->simpanGambarDetail($produk, (array) $request->file('gambar_detail', []), $fileBaru);

                if (array_key_exists('varian', $validated)) {
                    $this->syncVarian($produk, $validated['varian'] ?? []);
                }
            });
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui produk.', ['id' => $id, 'error' => $e->getMessage()]);
            $this->hapusFile($fileBaru);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui produk.',
                'data' => null,
            ], 500);
        }

        // Hapus file fisik lama setelah transaksi sukses.
        $this->hapusFile($fileLama);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => new ProdukResource($produk->fresh(['kategori', 'gambar', 'varian'])),
        ]);
    }

    /**
     * Soft delete produk + hapus file fisik gambar (utama & detail).
     */
    public function destroy(int $id): JsonResponse
    {
        $produk = Produk::query()->with('gambar')->find($id);

        if (! $produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $paths = $produk->gambar->pluck('path_gambar')->all();

        if ($produk->gambar_utama) {
            $paths[] = $produk->gambar_utama;
        }

        try {
            DB::transaction(function () use ($produk) {
                $produk->gambar()->delete();
                $produk->varian()->delete();
                $produk->delete(); // soft delete
            });
        } catch (Throwable $e) {
            Log::error('Gagal menghapus produk.', ['id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus produk.',
                'data' => null,
            ], 500);
        }

        $this->hapusFile($paths);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus.',
            'data' => null,
        ]);
    }

    /**
     * Tambah satu gambar detail produk.
     */
    public function storeGambar(StoreProdukGambarRequest $request, int $id): JsonResponse
    {
        $produk = Produk::query()->find($id);

        if (! $produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $fileBaru = [];

        try {
            $path = $this->simpanGambar($request->file('gambar'), $fileBaru);

            $gambar = $produk->gambar()->create([
                'path_gambar' => $path,
                'urutan' => ((int) $produk->gambar()->max('urutan')) + 1,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal menambahkan gambar produk.', ['id' => $id, 'error' => $e->getMessage()]);
            $this->hapusFile($fileBaru);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan gambar produk.',
                'data' => null,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Gambar produk berhasil ditambahkan.',
            'data' => new ProdukGambarResource($gambar),
        ], 201);
    }

    /**
     * Hapus satu gambar detail produk (file fisik ikut dihapus).
     */
    public function destroyGambar(int $id, int $gambarId): JsonResponse
    {
        $produk = Produk::query()->find($id);
        $gambar = $produk?->gambar()->find($gambarId);

        if (! $produk || ! $gambar) {
            return response()->json([
                'success' => false,
                'message' => 'Gambar produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $path = $gambar->path_gambar;
        $gambar->delete();
        $this->hapusFile([$path]);

        return response()->json([
            'success' => true,
            'message' => 'Gambar produk berhasil dihapus.',
            'data' => null,
        ]);
    }

    /**
     * Tambah satu varian produk.
     */
    public function storeVarian(StoreVarianRequest $request, int $id): JsonResponse
    {
        $produk = Produk::query()->find($id);

        if (! $produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $validated = $request->validated();
        $urutan = $validated['urutan'] ?? (((int) $produk->varian()->max('urutan')) + 1);

        $varian = $produk->varian()->create([
            'nama_varian' => $validated['nama_varian'],
            'sku_varian' => $validated['sku_varian'] ?? null,
            'harga_tambahan' => $validated['harga_tambahan'] ?? 0,
            'stok' => $validated['stok'] ?? 0,
            'keterangan' => $validated['keterangan'] ?? null,
            'urutan' => $urutan,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Varian produk berhasil ditambahkan.',
            'data' => new ProdukVarianResource($varian),
        ], 201);
    }

    /**
     * Update satu varian produk.
     */
    public function updateVarian(UpdateVarianRequest $request, int $id, int $varianId): JsonResponse
    {
        $produk = Produk::query()->find($id);
        $varian = $produk?->varian()->find($varianId);

        if (! $produk || ! $varian) {
            return response()->json([
                'success' => false,
                'message' => 'Varian produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $varian->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Varian produk berhasil diperbarui.',
            'data' => new ProdukVarianResource($varian->fresh()),
        ]);
    }

    /**
     * Hapus satu varian produk.
     */
    public function destroyVarian(int $id, int $varianId): JsonResponse
    {
        $produk = Produk::query()->find($id);
        $varian = $produk?->varian()->find($varianId);

        if (! $produk || ! $varian) {
            return response()->json([
                'success' => false,
                'message' => 'Varian produk tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $varian->delete();

        return response()->json([
            'success' => true,
            'message' => 'Varian produk berhasil dihapus.',
            'data' => null,
        ]);
    }

    // ========================================
    // HELPER
    // ========================================

    /**
     * Ambil data produk dari hasil validasi.
     * $hanyaYangDikirim = true → hanya field yang ada di payload (untuk update parsial).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function dataProdukDariValidasi(array $validated, bool $hanyaYangDikirim = false): array
    {
        $fields = [
            'nama_produk' => null,
            'sku' => null,
            'kategori_id' => null,
            'harga' => null,
            'harga_coret' => null,
            'stok' => 0,
            'stok_minimum' => 0,
            'berat' => null,
            'porsi' => null,
            'waktu_persiapan' => null,
            'is_halal' => true,
            'is_preorder' => false,
            'is_rekomendasi' => false,
            'deskripsi' => null,
            'status' => Produk::STATUS_DRAFT,
        ];

        $data = [];

        foreach ($fields as $field => $default) {
            if ($hanyaYangDikirim) {
                if (array_key_exists($field, $validated)) {
                    $data[$field] = $validated[$field];
                }

                continue;
            }

            $data[$field] = array_key_exists($field, $validated) ? $validated[$field] : $default;
        }

        return $data;
    }

    /**
     * ID kategori yang dipilih + seluruh turunannya (untuk filter produk per kategori).
     *
     * @return array<int, int>
     */
    private function kategoriIdsDenganAnak(int $kategoriId): array
    {
        $semuaKategori = Referensi::query()
            ->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)
            ->get(['id', 'parent_id']);

        $ids = [$kategoriId];
        $frontier = [$kategoriId];

        while ($frontier !== []) {
            $anak = $semuaKategori->whereIn('parent_id', $frontier)->pluck('id')->all();
            $anak = array_values(array_diff($anak, $ids));

            $ids = array_merge($ids, $anak);
            $frontier = $anak;
        }

        return $ids;
    }

    /**
     * Simpan file gambar ke storage/app/public/produk/{YYYY-MM}/{uuid}.{ext}.
     * Path dicatat ke $fileBaru agar bisa dibersihkan bila transaksi gagal.
     *
     * @param  array<int, string>  $fileBaru
     */
    private function simpanGambar(UploadedFile $file, array &$fileBaru): string
    {
        $folder = 'produk/' . now()->format('Y-m');
        $namaFile = Str::uuid()->toString() . '.' . $file->extension();

        $path = $file->storeAs($folder, $namaFile, self::DISK);

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan file gambar ke storage.');
        }

        $fileBaru[] = $path;

        return $path;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $fileBaru
     */
    private function simpanGambarDetail(Produk $produk, array $files, array &$fileBaru): void
    {
        $urutan = (int) ($produk->gambar()->max('urutan') ?? 0);

        foreach ($files as $file) {
            $urutan++;

            $produk->gambar()->create([
                'path_gambar' => $this->simpanGambar($file, $fileBaru),
                'urutan' => $urutan,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $varian
     */
    private function simpanVarianBaru(Produk $produk, array $varian): void
    {
        foreach (array_values($varian) as $index => $row) {
            $produk->varian()->create($this->dataVarianDariPayload($row, $index + 1));
        }
    }

    /**
     * Sinkronkan daftar varian produk dengan payload (update jika ada id, create jika tidak,
     * hapus yang tidak ada di payload).
     *
     * @param  array<int, array<string, mixed>>  $varian
     */
    private function syncVarian(Produk $produk, array $varian): void
    {
        $idDipakai = [];

        foreach (array_values($varian) as $index => $row) {
            $data = $this->dataVarianDariPayload($row, $index + 1);

            $varianModel = ! empty($row['id'])
                ? $produk->varian()->find($row['id'])
                : null;

            if ($varianModel) {
                $varianModel->update($data);
            } else {
                $varianModel = $produk->varian()->create($data);
            }

            $idDipakai[] = $varianModel->id;
        }

        if ($idDipakai === []) {
            $produk->varian()->delete();

            return;
        }

        $produk->varian()->whereNotIn('id', $idDipakai)->delete();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function dataVarianDariPayload(array $row, int $urutanDefault): array
    {
        return [
            'nama_varian' => $row['nama_varian'],
            'sku_varian' => $row['sku_varian'] ?? null,
            'harga_tambahan' => $row['harga_tambahan'] ?? 0,
            'stok' => $row['stok'] ?? 0,
            'keterangan' => $row['keterangan'] ?? null,
            'urutan' => $row['urutan'] ?? $urutanDefault,
            'is_active' => $row['is_active'] ?? true,
        ];
    }

    /**
     * Hapus file fisik dari storage (aman bila file tidak ada / gagal).
     *
     * @param  array<int, string|null>  $paths
     */
    private function hapusFile(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            try {
                Storage::disk(self::DISK)->delete($path);
            } catch (Throwable $e) {
                Log::warning('Gagal menghapus file produk.', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
