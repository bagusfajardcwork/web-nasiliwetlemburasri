<?php

namespace App\Http\Requests\Produk;

use App\Models\Referensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKategoriProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_referensi' => ['required', 'string', 'max:150', Rule::unique('referensi', 'nama_referensi')],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:170',
                Rule::unique('referensi', 'slug')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'icon' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_referensi.required' => 'Nama kategori wajib diisi.',
            'nama_referensi.unique' => 'Nama kategori sudah digunakan.',
            'parent_id.exists' => 'Kategori induk tidak valid.',
            'slug.unique' => 'Slug sudah digunakan kategori lain.',
        ];
    }
}
