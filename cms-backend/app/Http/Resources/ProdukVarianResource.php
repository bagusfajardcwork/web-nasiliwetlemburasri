<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProdukVarianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'produk_id' => $this->produk_id,
            'nama_varian' => $this->nama_varian,
            'sku_varian' => $this->sku_varian,
            'harga_tambahan' => $this->harga_tambahan,
            'stok' => $this->stok,
            'keterangan' => $this->keterangan,
            'urutan' => $this->urutan,
            'is_active' => $this->is_active,
        ];
    }
}
