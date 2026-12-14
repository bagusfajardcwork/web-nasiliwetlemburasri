<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Referensi extends Model
{
    /** Jenis referensi untuk kategori produk (bertingkat via parent_id). */
    public const JENIS_KATEGORI_PRODUK = 2;

    protected $table = 'referensi';

    protected $fillable = [
        'jenis',
        'parent_id',
        'nama_referensi',
        'slug',
        'urutan',
        'icon',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => 'integer',
            'parent_id' => 'integer',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Referensi $referensi): void {
            // Slug hanya dikelola untuk kategori produk (jenis = 2).
            // Auto-generate dari nama_referensi jika kosong (unik dalam jenis = 2).
            if ((int) $referensi->jenis === self::JENIS_KATEGORI_PRODUK && blank($referensi->slug)) {
                $referensi->slug = static::generateUniqueSlug(
                    (string) $referensi->nama_referensi,
                    $referensi->id
                );
            }
        });
    }

    // ========================================
    // RELASI
    // ========================================

    /**
     * Kategori induk (self-referencing).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Sub-kategori produk (self-referencing, hanya jenis = 2).
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('jenis', self::JENIS_KATEGORI_PRODUK)
            ->orderBy('urutan')
            ->orderBy('nama_referensi');
    }

    // ========================================
    // SCOPE
    // ========================================

    /**
     * Kategori produk: WAJIB filter jenis = 2 dulu, baru is_active = 1.
     */
    public function scopeKategoriProduk(Builder $query): Builder
    {
        return $query->where('jenis', self::JENIS_KATEGORI_PRODUK)
            ->where('is_active', 1);
    }

    // ========================================
    // TREE / DROPDOWN
    // ========================================

    /**
     * Kategori produk (jenis = 2) berbentuk tree/hierarki untuk dropdown.
     *
     * @param  bool  $hanyaAktif  true = hanya is_active = 1 (dropdown), false = semua (halaman manajemen).
     * @return array<int, array<string, mixed>>
     */
    public static function getTree(bool $hanyaAktif = true): array
    {
        /** @var Collection<int, self> $kategori */
        $kategori = static::query()
            ->when(
                $hanyaAktif,
                fn (Builder $query) => $query->kategoriProduk(),
                fn (Builder $query) => $query->where('jenis', self::JENIS_KATEGORI_PRODUK)
            )
            ->orderBy('urutan')
            ->orderBy('nama_referensi')
            ->get();

        return static::buildTree($kategori);
    }

    /**
     * Versi datar (flat) dari tree untuk dropdown ber-indentasi "└─ ".
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getFlatTree(): array
    {
        return static::flattenTree(static::getTree(), 1);
    }

    /**
     * @param  Collection<int, self>  $kategori
     * @return array<int, array<string, mixed>>
     */
    protected static function buildTree(Collection $kategori): array
    {
        // parent_id NULL dijadikan key 0 agar mudah di-group.
        $grouped = $kategori->groupBy(fn (self $item) => $item->parent_id ?? 0);

        $build = function (int $parentId) use (&$build, $grouped): array {
            return $grouped->get($parentId, new Collection())
                ->map(fn (self $item) => [
                    'id' => $item->id,
                    'parent_id' => $item->parent_id,
                    'nama_referensi' => $item->nama_referensi,
                    'slug' => $item->slug,
                    'urutan' => $item->urutan,
                    'icon' => $item->icon,
                    'deskripsi' => $item->deskripsi,
                    'is_active' => $item->is_active,
                    'children' => $build($item->id),
                ])
                ->values()
                ->all();
        };

        return $build(0);
    }

    /**
     * @param  array<int, array<string, mixed>>  $tree
     * @return array<int, array<string, mixed>>
     */
    protected static function flattenTree(array $tree, int $level): array
    {
        $flat = [];

        foreach ($tree as $node) {
            $children = $node['children'] ?? [];
            unset($node['children']);

            $node['level'] = $level;
            $node['label'] = $level > 1
                ? str_repeat('└─ ', $level - 1) . $node['nama_referensi']
                : $node['nama_referensi'];

            $flat[] = $node;
            $flat = array_merge($flat, static::flattenTree($children, $level + 1));
        }

        return $flat;
    }

    // ========================================
    // GENERATOR
    // ========================================

    /**
     * Slug unik dalam lingkup kategori produk (jenis = 2).
     * Jika bentrok → nama-1, nama-2, dst.
     */
    protected static function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama);
        $base = $base !== '' ? $base : 'kategori';

        $slug = $base;
        $counter = 1;

        while (static::query()
            ->where('jenis', self::JENIS_KATEGORI_PRODUK)
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}