<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Produk\ReorderKategoriProdukRequest;
use App\Http\Requests\Produk\StoreKategoriProdukRequest;
use App\Http\Requests\Produk\UpdateKategoriProdukRequest;
use App\Http\Resources\KategoriProdukResource;
use App\Models\Produk;
use App\Models\Referensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReferensiController extends Controller
{
    /**
     * Menampilkan semua data referensi tanpa pagination.
     */
    public function index(): JsonResponse
    {
        $referensi = Referensi::query()
            ->select('id', 'jenis', 'nama_referensi', 'deskripsi', 'is_active')
            ->orderBy('nama_referensi')
            ->get();

        return response()->json([
            'message' => 'Data referensi berhasil diambil.',
            'data' => $referensi,
        ]);
    }

    /**
     * Menampilkan data referensi dengan pagination dan fitur pencarian.
     */
    public function referensi_paging(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $perPage = $validated['perPage'] ?? 10;

        $referensi = Referensi::query()
            ->select('id', 'jenis', 'nama_referensi', 'deskripsi', 'is_active', 'created_at', 'updated_at')
            ->where('jenis', '=', 0)
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('nama_referensi', 'like', "%{$search}%");
            })
            ->orderBy('nama_referensi')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Data referensi berhasil diambil.',
            'data' => $referensi->items(),
            'pagination' => [
                'currentPage' => $referensi->currentPage(),
                'perPage' => $referensi->perPage(),
                'total' => $referensi->total(),
                'totalPages' => $referensi->lastPage(),
            ],
        ]);
    }

    /**
    * Menampilkan data jenis referensi dengan pagination dan fitur pencarian.
    */
    public function jenis_referensi_paging(Request $request, int $jenis_referensi): JsonResponse
    {
        // 1. Validasi query string (page, perPage, search)
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $perPage = $validated['perPage'] ?? 10;

        // 2. Query Builder
        $data = Referensi::query()
            ->select('id', 'jenis', 'nama_referensi', 'deskripsi', 'is_active', 'created_at', 'updated_at')
            // Wajib: Filter berdasarkan parameter dari URL (eksak match)
            ->where('jenis', '=', $jenis_referensi)
            // Opsional: Filter tambahan berdasarkan pencarian nama di dalam jenis tersebut
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('nama_referensi', 'like', "%{$search}%");
            })
            ->orderBy('nama_referensi')
            ->paginate($perPage);

        // 3. Response
        return response()->json([
            'message' => 'Data referensi berhasil diambil.',
            'data' => $data->items(),
            'pagination' => [
                'currentPage' => $data->currentPage(),
                'perPage' => $data->perPage(),
                'total' => $data->total(),
                'totalPages' => $data->lastPage(),
            ],
        ]);
    }

    /**
    * Menyimpan data referensi baru.
    */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'integer'],
            'nama_referensi' => ['required', 'string', 'max:150', 'unique:referensi,nama_referensi'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Pastikan is_active memiliki nilai default jika tidak dikirim oleh client
        $validated['is_active'] = $validated['is_active'] ?? true;

        $referensi = Referensi::create($validated);

        return response()->json([
            'message' => 'Referensi berhasil ditambahkan.',
            'data' => $referensi,
        ], 201);
    }

    /**
     * Menampilkan detail satu data referensi berdasarkan ID.
     */
    public function show(int $id): JsonResponse
    {
        $referensi = Referensi::query()
            ->select('id', 'jenis', 'nama_referensi', 'deskripsi', 'is_active', 'created_at', 'updated_at')
            ->find($id);

        if (!$referensi) {
            return response()->json([
                'message' => 'Data referensi tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'message' => 'Detail referensi berhasil diambil.',
            'data' => $referensi,
        ]);
    }

    /**
     * Memperbarui data referensi yang ada.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $referensi = Referensi::findOrFail($id);

        $validated = $request->validate([
            'jenis' => ['required', 'integer'],
            'nama_referensi' => [
                'required',
                'string',
                'max:150',
                Rule::unique('referensi', 'nama_referensi')->ignore($referensi->id, 'id'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $referensi->update($validated);

        return response()->json([
            'message' => 'Referensi berhasil diperbarui.',
            'data' => $referensi->fresh(),
        ]);
    }

    /**
     * Menghapus data referensi.
     */
    public function destroy(int $id): JsonResponse
    {
        $referensi = Referensi::findOrFail($id);
        $referensi->delete();

        return response()->json([
            'message' => 'Referensi berhasil dihapus.',
        ]);
    }

    // ========================================
    // KATEGORI PRODUK (referensi jenis = 2)
    // ========================================

    /**
     * Kategori produk aktif (jenis = 2, is_active = 1) dalam bentuk tree.
     *
     * Query ?all=1 → sertakan kategori non-aktif (halaman manajemen kategori).
     */
    public function kategoriProdukTree(Request $request): JsonResponse
    {
        $semua = $request->boolean('all');

        return response()->json([
            'success' => true,
            'message' => 'Data kategori produk berhasil diambil.',
            'data' => Referensi::getTree(! $semua),
        ]);
    }

    /**
     * Kategori produk dalam bentuk flat ber-indentasi (untuk dropdown).
     */
    public function kategoriProdukFlat(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data kategori produk berhasil diambil.',
            'data' => Referensi::getFlatTree(),
        ]);
    }

    /**
     * Menyimpan kategori produk baru (jenis = 2).
     */
    public function storeKategoriProduk(StoreKategoriProdukRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $kategori = Referensi::query()->create([
                'jenis' => Referensi::JENIS_KATEGORI_PRODUK,
                'parent_id' => $validated['parent_id'] ?? null,
                'nama_referensi' => $validated['nama_referensi'],
                'slug' => $validated['slug'] ?? null,
                'urutan' => $validated['urutan'] ?? 0,
                'icon' => $validated['icon'] ?? null,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal menambahkan kategori produk.', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan kategori produk.',
                'data' => null,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kategori produk berhasil ditambahkan.',
            'data' => new KategoriProdukResource($kategori->fresh()),
        ], 201);
    }

    /**
     * Memperbarui kategori produk (jenis = 2).
     */
    public function updateKategoriProduk(UpdateKategoriProdukRequest $request, int $id): JsonResponse
    {
        $kategori = $this->findKategoriProduk($id);

        if (! $kategori) {
            return $this->kategoriTidakDitemukan();
        }

        $validated = $request->validated();

        // parent_id tidak boleh diri sendiri / turunan sendiri.
        if (array_key_exists('parent_id', $validated) && $validated['parent_id'] !== null) {
            $parentId = (int) $validated['parent_id'];

            if ($parentId === $kategori->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Kategori tidak dapat menjadi induk bagi dirinya sendiri.',
                ]);
            }

            if ($this->adalahKeturunan($kategori->id, $parentId)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Kategori induk tidak boleh berasal dari sub-kategori kategori ini.',
                ]);
            }
        }

        $kategori->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori produk berhasil diperbarui.',
            'data' => new KategoriProdukResource($kategori->fresh()),
        ]);
    }

    /**
     * Menghapus kategori produk (jenis = 2) bila tidak punya sub-kategori & tidak dipakai produk.
     */
    public function destroyKategoriProduk(int $id): JsonResponse
    {
        $kategori = $this->findKategoriProduk($id);

        if (! $kategori) {
            return $this->kategoriTidakDitemukan();
        }

        if ($kategori->children()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori masih memiliki sub-kategori. Pindahkan atau hapus sub-kategori terlebih dahulu.',
                'data' => null,
            ], 422);
        }

        // produk.kategori_id = FK RESTRICT (termasuk produk yang sudah soft delete).
        if (Produk::withTrashed()->where('kategori_id', $kategori->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori masih digunakan oleh produk. Pindahkan produk ke kategori lain terlebih dahulu.',
                'data' => null,
            ], 422);
        }

        $kategori->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori produk berhasil dihapus.',
            'data' => null,
        ]);
    }

    /**
     * Reorder kategori produk (ubah urutan dan/atau induk).
     * Payload: items = [{ id, parent_id, urutan }]
     */
    public function reorderKategoriProduk(ReorderKategoriProdukRequest $request): JsonResponse
    {
        $items = $request->validated('items');

        try {
            DB::transaction(function () use ($items) {
                foreach ($items as $item) {
                    if ((int) ($item['parent_id'] ?? 0) === (int) $item['id']) {
                        throw ValidationException::withMessages([
                            'items' => 'Kategori tidak dapat menjadi induk bagi dirinya sendiri.',
                        ]);
                    }

                    $kategori = $this->findKategoriProduk((int) $item['id']);

                    if (! $kategori) {
                        continue;
                    }

                    $parentId = $item['parent_id'] ?? null;

                    if ($parentId !== null && $this->adalahKeturunan($kategori->id, (int) $parentId)) {
                        throw ValidationException::withMessages([
                            'items' => 'Kategori induk tidak boleh berasal dari sub-kategori kategori ini.',
                        ]);
                    }

                    $kategori->update([
                        'parent_id' => $parentId,
                        'urutan' => (int) $item['urutan'],
                    ]);
                }
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan urutan kategori produk.', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan urutan kategori produk.',
                'data' => null,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Urutan kategori produk berhasil disimpan.',
            'data' => Referensi::getTree(),
        ]);
    }

    /**
     * Cari kategori produk (WAJIB filter jenis = 2 dulu).
     */
    private function findKategoriProduk(int $id): ?Referensi
    {
        return Referensi::query()
            ->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)
            ->find($id);
    }

    private function kategoriTidakDitemukan(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Kategori produk tidak ditemukan.',
            'data' => null,
        ], 404);
    }

    /**
     * Cek apakah $idKandidatInduk adalah keturunan dari $idKategori
     * (mencegah hierarki melingkar).
     */
    private function adalahKeturunan(int $idKategori, int $idKandidatInduk): bool
    {
        $parentId = Referensi::query()
            ->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)
            ->whereKey($idKandidatInduk)
            ->value('parent_id');

        $dicek = 0;

        while ($parentId !== null && $dicek < 50) {
            if ((int) $parentId === $idKategori) {
                return true;
            }

            $parentId = Referensi::query()
                ->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)
                ->whereKey($parentId)
                ->value('parent_id');

            $dicek++;
        }

        return false;
    }
}