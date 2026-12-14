<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProdukVarian extends Model
{
    protected $table = 'produk_varian';

    protected $fillable = [
        'produk_id',
        'nama_varian',
        'sku_varian',
        'harga_tambahan',
        'stok',
        'keterangan',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'produk_id' => 'integer',
            'harga_tambahan' => 'decimal:2',
            'stok' => 'integer',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
