<?php

namespace App\Http\Requests\Produk;

use App\Models\Referensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKategoriProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kategoriId = $this->route('id');

        return [
            'nama_referensi' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('referensi', 'nama_referensi')->ignore($kategoriId),
            ],
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('referensi', 'id')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK)),
            ],
            'slug' => [
                'sometimes',
                'nullable',
                'string',
                'max:170',
                Rule::unique('referensi', 'slug')
                    ->where(fn ($query) => $query->where('jenis', Referensi::JENIS_KATEGORI_PRODUK))
                    ->ignore($kategoriId),
            ],
            'urutan' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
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
