<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referensi extends Model
{
    protected $table = 'referensi';

    protected $fillable = [
        'jenis',
        'nama_referensi',
        'deskripsi',
        'is_active',
    ];
}