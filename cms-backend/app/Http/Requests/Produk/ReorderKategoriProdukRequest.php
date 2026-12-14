<?php

namespace App\Http\Requests\Produk;

use App\Models\Referensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Payload reorder: items = [{ id, parent_id, urutan }, ...]
 */
class ReorderKategoriProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => [
                'required',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],
            'items.*.parent_id' => [
                'nullable',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],
            'items.*.urutan' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Data urutan kategori wajib dikirim.',
            'items.*.id.exists' => 'Kategori produk tidak ditemukan.',
            'items.*.parent_id.exists' => 'Kategori induk tidak valid.',
        ];
    }
}
