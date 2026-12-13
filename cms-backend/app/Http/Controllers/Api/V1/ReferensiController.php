<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Referensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
}