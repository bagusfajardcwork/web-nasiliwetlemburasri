<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Modul;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ModulController extends Controller
{
    public function index(): JsonResponse
    {
        $moduls = Modul::query()
            ->select('id', 'nama_modul', 'deskripsi')
            ->orderBy('nama_modul')
            ->get();

        return response()->json([
            'message' => 'Data modul berhasil diambil.',
            'data' => $moduls,
        ]);
    }

    public function moduls_paging(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $perPage = $validated['perPage'] ?? 10;

        $moduls = Modul::query()
            ->select('id', 'nama_modul', 'deskripsi', 'created_at', 'updated_at')
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('nama_modul', 'like', "%{$search}%");
            })
            ->orderBy('nama_modul')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Data modul berhasil diambil.',
            'data' => $moduls->items(),
            'pagination' => [
                'currentPage' => $moduls->currentPage(),
                'perPage' => $moduls->perPage(),
                'total' => $moduls->total(),
                'totalPages' => $moduls->lastPage(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_modul' => ['required', 'string', 'max:150', 'unique:modul,nama_modul'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ]);

        $modul = Modul::create($validated);

        return response()->json([
            'message' => 'Modul berhasil ditambahkan.',
            'data' => $modul,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $modul = Modul::query()
            ->select('id', 'nama_modul', 'deskripsi', 'created_at', 'updated_at')
            ->find($id);

        if (!$modul) {
            return response()->json([
                'message' => 'Data modul tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'message' => 'Detail modul berhasil diambil.',
            'data' => $modul,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $modul = Modul::findOrFail($id);

        $validated = $request->validate([
            'nama_modul' => [
                'required',
                'string',
                'max:150',
                Rule::unique('modul', 'nama_modul')->ignore($modul->id, 'id'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ]);

        $modul->update($validated);

        return response()->json([
            'message' => 'Modul berhasil diperbarui.',
            'data' => $modul->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $modul = Modul::findOrFail($id);
        $modul->delete();

        return response()->json([
            'message' => 'Modul berhasil dihapus.',
        ]);
    }
}