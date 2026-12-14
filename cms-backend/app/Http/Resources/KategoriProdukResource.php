<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KategoriProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'jenis' => $this->jenis,
            'parent_id' => $this->parent_id,
            'nama_referensi' => $this->nama_referensi,
            'slug' => $this->slug,
            'urutan' => $this->urutan,
            'icon' => $this->icon,
            'deskripsi' => $this->deskripsi,
            'is_active' => $this->is_active,
        ];
    }
}
