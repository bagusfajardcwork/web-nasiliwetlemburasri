<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_produk' => $this->nama_produk,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'kategori_id' => $this->kategori_id,
            'kategori' => new KategoriProdukResource($this->whenLoaded('kategori')),
            'harga' => $this->harga,
            'harga_coret' => $this->harga_coret,
            'stok' => $this->stok,
            'stok_minimum' => $this->stok_minimum,
            'berat' => $this->berat,
            'porsi' => $this->porsi,
            'waktu_persiapan' => $this->waktu_persiapan,
            'is_halal' => $this->is_halal,
            'is_preorder' => $this->is_preorder,
            'is_rekomendasi' => $this->is_rekomendasi,
            'deskripsi' => $this->deskripsi,
            'gambar_utama' => $this->gambar_utama,
            'gambar_utama_url' => $this->gambar_utama
                ? Storage::disk('public')->url($this->gambar_utama)
                : null,
            'status' => $this->status,
            'gambar' => ProdukGambarResource::collection($this->whenLoaded('gambar')),
            'varian' => ProdukVarianResource::collection($this->whenLoaded('varian')),
            'total_stok' => $this->resource->getTotalStok(),
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'updated_by' => $this->updated_by,
            'updater_name' => $this->whenLoaded('updater', fn () => $this->updater?->name),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
            'deleted_at' => $this->deleted_at?->toJSON(),
        ];
    }
}
