<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_varian', function (Blueprint $table) {
            $table->id();

            // Tipe mengikuti produk.id (BIGINT UNSIGNED dari $table->id()).
            $table->unsignedBigInteger('produk_id');
            $table->string('nama_varian', 150);
            $table->string('sku_varian', 50)->nullable()->unique('produk_varian_sku_varian_unique');

            // Delta dari harga utama, boleh negatif.
            $table->decimal('harga_tambahan', 15, 2)->default(0);
            $table->integer('stok')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('produk_id', 'produk_varian_produk_id_produk_id_fk');

            $table->foreign('produk_id', 'produk_varian_produk_id_produk_id_fk')
                ->references('id')
                ->on('produk')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_varian');
    }
};
