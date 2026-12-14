<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProdukGambar extends Model
{
    protected $table = 'produk_gambar';

    protected $fillable = [
        'produk_id',
        'path_gambar',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'produk_id' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
