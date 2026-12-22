<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Soal2 extends Model
{
    protected $table = 'tbl_soal_2';
    protected $primaryKey = 'id_soal';
    public $timestamps = false;

    protected $fillable = [
        'soal', 'a', 'b', 'c', 'knc_jawaban', 'gambar', 'tanggal', 'aktif', 'poin_a', 'poin_b', 'poin_c',
    ];
}
