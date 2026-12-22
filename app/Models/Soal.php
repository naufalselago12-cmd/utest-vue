<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Soal extends Model
{
    protected $table = 'tbl_soal';
    protected $primaryKey = 'id_soal';
    public $timestamps = false;

    protected $fillable = [
        'soal', 'a', 'b', 'c', 'd', 'knc_jawaban', 'gambar', 'tanggal', 'aktif',
    ];
}
