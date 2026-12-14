<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use RuntimeException;

class Produk extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_AKTIF,
        self::STATUS_NONAKTIF,
    ];

    protected $table = 'produk';

    protected $fillable = [
        'nama_produk',
        'slug',
        'sku',
        'kategori_id',
        'harga',
        'harga_coret',
        'stok',
        'stok_minimum',
        'berat',
        'porsi',
        'waktu_persiapan',
        'is_halal',
        'is_preorder',
        'is_rekomendasi',
        'deskripsi',
        'gambar_utama',
        'status',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'kategori_id' => 'integer',
            'harga' => 'decimal:2',
            'harga_coret' => 'decimal:2',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'berat' => 'integer',
            'waktu_persiapan' => 'integer',
            'is_halal' => 'boolean',
            'is_preorder' => 'boolean',
            'is_rekomendasi' => 'boolean',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Produk $produk): void {
            // Slug: auto-generate dari nama_produk jika kosong (unik, suffix -1, -2, ...).
            if (blank($produk->slug)) {
                $produk->slug = static::generateUniqueSlug((string) $produk->nama_produk, $produk->id);
            }

            // SKU: auto-generate PRD-YYYYMM-XXXX jika kosong.
            if (blank($produk->sku)) {
                $produk->sku = static::generateUniqueSku();
            }
        });
    }

    // ========================================
    // RELASI
    // ========================================

    /**
     * Kategori produk (tabel referensi, jenis = 2).
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Referensi::class, 'kategori_id');
    }

    public function gambar(): HasMany
    {
        return $this->hasMany(ProdukGambar::class, 'produk_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function varian(): HasMany
    {
        return $this->hasMany(ProdukVarian::class, 'produk_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ========================================
    // SCOPE
    // ========================================

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeRekomendasi(Builder $query): Builder
    {
        return $query->where('is_rekomendasi', true);
    }

    public function scopeByKategori(Builder $query, int $kategoriId): Builder
    {
        return $query->where('kategori_id', $kategoriId);
    }

    // ========================================
    // METHOD
    // ========================================

    /**
     * Total stok = stok utama + seluruh stok varian.
     */
    public function getTotalStok(): int
    {
        $stokVarian = $this->relationLoaded('varian')
            ? (int) $this->varian->sum('stok')
            : (int) $this->varian()->sum('stok');

        return (int) $this->stok + $stokVarian;
    }

    // ========================================
    // GENERATOR
    // ========================================

    /**
     * Slug unik dari nama produk. Jika bentrok → nama-1, nama-2, dst.
     * Termasuk produk yang sudah soft delete (unique index DB menghitungnya).
     */
    protected static function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama);
        $base = $base !== '' ? $base : 'produk';

        $slug = $base;
        $counter = 1;

        while (static::query()
            ->withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * SKU unik dengan format PRD-YYYYMM-XXXX (4 digit acak).
     */
    protected static function generateUniqueSku(): string
    {
        $prefix = 'PRD-' . now()->format('Ym') . '-';

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $sku = $prefix . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

            if (! static::query()->withTrashed()->where('sku', $sku)->exists()) {
                return $sku;
            }
        }

        throw new RuntimeException('Gagal meng-generate SKU unik untuk produk.');
    }
}
