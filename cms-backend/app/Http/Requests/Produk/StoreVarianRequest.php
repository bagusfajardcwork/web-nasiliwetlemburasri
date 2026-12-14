<?php

namespace App\Http\Requests\Produk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVarianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_varian' => ['required', 'string', 'max:150'],
            'sku_varian' => ['nullable', 'string', 'max:50', Rule::unique('produk_varian', 'sku_varian')],
            'harga_tambahan' => ['nullable', 'numeric'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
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
