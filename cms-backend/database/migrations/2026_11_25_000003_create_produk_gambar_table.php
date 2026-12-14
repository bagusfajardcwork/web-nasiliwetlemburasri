<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_gambar', function (Blueprint $table) {
            $table->id();

            // Tipe mengikuti produk.id (BIGINT UNSIGNED dari $table->id()).
            $table->unsignedBigInteger('produk_id');
            $table->string('path_gambar', 255);
            $table->integer('urutan')->default(0);

            $table->timestamps();

            $table->index('produk_id', 'produk_gambar_produk_id_produk_id_fk');

            $table->foreign('produk_id', 'produk_gambar_produk_id_produk_id_fk')
                ->references('id')
                ->on('produk')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_gambar');
    }
};
