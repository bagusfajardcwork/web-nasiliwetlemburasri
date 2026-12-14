<?php

namespace App\Http\Requests\Produk;

use App\Models\Produk;
use App\Models\Referensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update produk bersifat parsial: field yang tidak dikirim tidak diubah.
 */
class UpdateProdukRequest extends FormRequest
{
    /**
     * Otorisasi ditangani middleware permission:produk.update.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $produkId = $this->route('id');

        $rules = [
            'nama_produk' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('produk', 'nama_produk')->ignore($produkId),
            ],
            'sku' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('produk', 'sku')->ignore($produkId),
            ],

            // Kategori WAJIB dari referensi jenis = 2 (kategori produk).
            'kategori_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],

            'harga' => ['sometimes', 'required', 'numeric', 'min:0'],
            'harga_coret' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'stok' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'stok_minimum' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'berat' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'porsi' => ['sometimes', 'nullable', 'string', 'max:50'],
            'waktu_persiapan' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1440'],
            'is_halal' => ['sometimes', 'nullable', 'boolean'],
            'is_preorder' => ['sometimes', 'nullable', 'boolean'],
            'is_rekomendasi' => ['sometimes', 'nullable', 'boolean'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'nullable', Rule::in(Produk::STATUSES)],

            // Gambar utama: maks 1MB (1024 KB).
            'gambar_utama' => ['sometimes', 'nullable', 'file', 'max:1024', 'mimes:jpg,jpeg,png,webp'],

            // Gambar detail: maks 5 file, masing-masing maks 5MB.
            'gambar_detail' => ['sometimes', 'nullable', 'array', 'max:5'],
            'gambar_detail.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],

            // Varian (opsional): jika dikirim → seluruh daftar varian disinkronkan.
            'varian' => ['sometimes', 'nullable', 'array'],
            'varian.*.id' => ['nullable', 'integer'],
            'varian.*.nama_varian' => ['required', 'string', 'max:150'],
            'varian.*.harga_tambahan' => ['nullable', 'numeric'],
            'varian.*.stok' => ['nullable', 'integer', 'min:0'],
            'varian.*.keterangan' => ['nullable', 'string', 'max:255'],
            'varian.*.urutan' => ['nullable', 'integer', 'min:0'],
            'varian.*.is_active' => ['nullable', 'boolean'],
        ];

        if ($this->filled('harga')) {
            $rules['harga_coret'][] = 'gte:harga';
        }

        // SKU varian unik, abaikan varian yang sedang di-update.
        foreach ((array) $this->input('varian', []) as $index => $row) {
            $rules["varian.{$index}.sku_varian"] = [
                'nullable',
                'string',
                'max:50',
                'distinct',
                Rule::unique('produk_varian', 'sku_varian')->ignore(is_array($row) ? ($row['id'] ?? null) : null),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama_produk.unique' => 'Nama produk sudah terdaftar.',
            'sku.unique' => 'SKU sudah digunakan produk lain.',
            'kategori_id.exists' => 'Kategori tidak valid (harus kategori produk).',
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
