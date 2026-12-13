<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modul', function (Blueprint $table) {
            $table->string('nama_modul', 150)->unique('nama_modul_unique')->change();
        });
    }

    public function down(): void
    {
        Schema::table('modul', function (Blueprint $table) {
            $table->dropUnique('nama_modul_unique');
        });
    }
};