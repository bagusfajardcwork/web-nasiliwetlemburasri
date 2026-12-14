<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProdukGambarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'produk_id' => $this->produk_id,
            'path_gambar' => $this->path_gambar,
            'url' => $this->path_gambar
                ? Storage::disk('public')->url($this->path_gambar)
                : null,
            'urutan' => $this->urutan,
        ];
    }
}
