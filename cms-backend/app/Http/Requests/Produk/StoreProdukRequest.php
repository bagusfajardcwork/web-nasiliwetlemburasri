<?php

namespace App\Http\Requests\Produk;

use App\Models\Produk;
use App\Models\Referensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProdukRequest extends FormRequest
{
    /**
     * Otorisasi ditangani middleware permission:produk.create.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_produk' => ['required', 'string', 'max:150', Rule::unique('produk', 'nama_produk')],
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('produk', 'sku')],

            // Kategori WAJIB dari referensi jenis = 2 (kategori produk).
            'kategori_id' => [
                'required',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],

            'harga' => ['required', 'numeric', 'min:0'],
            'harga_coret' => ['nullable', 'numeric', 'min:0', 'gte:harga'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
            'berat' => ['nullable', 'integer', 'min:0'],
            'porsi' => ['nullable', 'string', 'max:50'],
            'waktu_persiapan' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'is_halal' => ['nullable', 'boolean'],
            'is_preorder' => ['nullable', 'boolean'],
            'is_rekomendasi' => ['nullable', 'boolean'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(Produk::STATUSES)],

            // Gambar utama: maks 1MB (1024 KB).
            'gambar_utama' => ['nullable', 'file', 'max:1024', 'mimes:jpg,jpeg,png,webp'],

            // Gambar detail: maks 5 file, masing-masing maks 5MB.
            'gambar_detail' => ['nullable', 'array', 'max:5'],
            'gambar_detail.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],

            // Varian (opsional).
            'varian' => ['nullable', 'array'],
            'varian.*.nama_varian' => ['required', 'string', 'max:150'],
            'varian.*.sku_varian' => ['nullable', 'string', 'max:50', 'distinct', Rule::unique('produk_varian', 'sku_varian')],
            'varian.*.harga_tambahan' => ['nullable', 'numeric'],
            'varian.*.stok' => ['nullable', 'integer', 'min:0'],
            'varian.*.keterangan' => ['nullable', 'string', 'max:255'],
            'varian.*.urutan' => ['nullable', 'integer', 'min:0'],
            'varian.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.unique' => 'Nama produk sudah terdaftar.',
            'sku.unique' => 'SKU sudah digunakan produk lain.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori tidak valid (harus kategori produk).',
            'harga.required' => 'Harga wajib diisi.',
            'harga_coret.gte' => 'Harga coret harus lebih besar atau sama dengan harga.',
            'gambar_utama.max' => 'Ukuran gambar utama maksimal 1MB.',
            'gambar_utama.mimes' => 'Gambar utama harus berformat jpg, jpeg, png, atau webp.',
            'gambar_detail.max' => 'Gambar detail maksimal 5 file.',
            'gambar_detail.*.max' => 'Ukuran tiap gambar detail maksimal 5MB.',
            'gambar_detail.*.mimes' => 'Gambar detail harus berformat jpg, jpeg, png, atau webp.',
            'varian.*.nama_varian.required' => 'Nama varian wajib diisi.',
        ];
    }
}
