<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table) {
            $table->id();

            $table->string('nama_produk', 150)->unique('produk_nama_produk_unique');
            $table->string('slug', 170)->unique('produk_slug_unique');
            $table->string('sku', 50)->unique('produk_sku_unique');

            // Kategori = referensi dengan jenis = 2.
            // Tipe mengikuti referensi.id (INTEGER signed) agar foreign key valid di MySQL.
            $table->integer('kategori_id');

            $table->decimal('harga', 15, 2);
            $table->decimal('harga_coret', 15, 2)->nullable();

            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->integer('berat')->nullable()->comment('gram');
            $table->string('porsi', 50)->nullable();
            $table->integer('waktu_persiapan')->nullable()->comment('menit');

            $table->boolean('is_halal')->default(true);
            $table->boolean('is_preorder')->default(false);
            $table->boolean('is_rekomendasi')->default(false);

            $table->longText('deskripsi')->nullable();
            $table->string('gambar_utama', 255)->nullable();

            $table->enum('status', ['draft', 'aktif', 'nonaktif'])->default('draft');

            // Tipe mengikuti users.id (INTEGER signed).
            $table->integer('created_by')->nullable();
            $table->integer('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('kategori_id', 'produk_kategori_id_referensi_id_fk');
            $table->index('status', 'produk_status_index');
            $table->index('created_by', 'produk_created_by_users_id_fk');
            $table->index('updated_by', 'produk_updated_by_users_id_fk');

            $table->foreign('kategori_id', 'produk_kategori_id_referensi_id_fk')
                ->references('id')
                ->on('referensi')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign('created_by', 'produk_created_by_users_id_fk')
                ->references('id')
                ->on('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            $table->foreign('updated_by', 'produk_updated_by_users_id_fk')
                ->references('id')
                ->on('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
