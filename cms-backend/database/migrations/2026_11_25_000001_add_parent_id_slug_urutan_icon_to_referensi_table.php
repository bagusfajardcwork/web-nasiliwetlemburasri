<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referensi', function (Blueprint $table) {
            // Kategori bertingkat (khusus jenis = 2):
            // NULL = kategori utama, terisi = sub-kategori.
            // Tipe mengikuti referensi.id (INTEGER signed) agar foreign key valid di MySQL.
            $table->integer('parent_id')->nullable()->after('jenis');

            $table->string('slug', 170)->nullable()->after('nama_referensi');
            $table->integer('urutan')->default(0)->after('slug');
            $table->string('icon', 50)->nullable()->after('urutan');

            $table->index('parent_id', 'referensi_parent_id_referensi_id_fk');

            $table->foreign('parent_id', 'referensi_parent_id_referensi_id_fk')
                ->references('id')
                ->on('referensi')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Slug unik per jenis (mis. jenis = 2 untuk kategori produk).
            $table->unique(['jenis', 'slug'], 'referensi_jenis_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::table('referensi', function (Blueprint $table) {
            $table->dropForeign('referensi_parent_id_referensi_id_fk');
            $table->dropUnique('referensi_jenis_slug_unique');
            $table->dropIndex('referensi_parent_id_referensi_id_fk');
            $table->dropColumn(['parent_id', 'slug', 'urutan', 'icon']);
        });
    }
};
