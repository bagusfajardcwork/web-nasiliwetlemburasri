<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Modul;
use App\Models\Referensi;
use Illuminate\Http\JsonResponse;

/**
 * Pusat endpoint data untuk kebutuhan selectize / dropdown di frontend.
 * Bentuk respons: { message, data: [{ id, nama }] }
 */
class SelectizeController extends Controller
{
    /**
     * Opsi modul untuk kebutuhan dropdown/selectize.
     */
    public function modulOptions(): JsonResponse
    {
        $data = Modul::query()
            ->select('id', 'nama_modul')
            ->orderBy('nama_modul')
            ->get()
            ->map(fn (Modul $item) => [
                'id' => $item->id,
                'nama' => $item->nama_modul,
            ])
            ->values();

        return response()->json([
            'message' => 'Data opsi modul berhasil diambil.',
            'data' => $data,
        ]);
    }

    /**
     * Opsi referensi berdasarkan jenis.
     * Contoh: jenis = 1 -> create, read, update, delete (Aksi CRUD).
     */
    public function referensiOptions(int $jenis): JsonResponse
    {
        $data = Referensi::query()
            ->select('id', 'nama_referensi')
            ->where('jenis', '=', $jenis)
            ->where('is_active', true)
            ->orderBy('nama_referensi')
            ->get()
            ->map(fn (Referensi $item) => [
                'id' => $item->id,
                'nama' => $item->nama_referensi,
            ])
            ->values();

        return response()->json([
            'message' => 'Data opsi referensi berhasil diambil.',
            'data' => $data,
        ]);
    }
}
