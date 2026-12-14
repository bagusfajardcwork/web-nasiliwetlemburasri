<?php

namespace App\Http\Requests\Produk;

use Illuminate\Foundation\Http\FormRequest;

class StoreProdukGambarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gambar' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
        ];
    }

    public function messages(): array
    {
        return [
            'gambar.required' => 'File gambar wajib dipilih.',
            'gambar.max' => 'Ukuran gambar detail maksimal 5MB.',
            'gambar.mimes' => 'Gambar detail harus berformat jpg, jpeg, png, atau webp.',
        ];
    }
}
