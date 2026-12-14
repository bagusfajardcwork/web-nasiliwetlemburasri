<?php

namespace App\Http\Requests\Produk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVarianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_varian' => ['sometimes', 'required', 'string', 'max:150'],
            'sku_varian' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('produk_varian', 'sku_varian')->ignore($this->route('varianId')),
            ],
            'harga_tambahan' => ['sometimes', 'nullable', 'numeric'],
            'stok' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:255'],
            'urutan' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_varian.required' => 'Nama varian wajib diisi.',
            'sku_varian.unique' => 'SKU varian sudah digunakan.',
        ];
    }
}
