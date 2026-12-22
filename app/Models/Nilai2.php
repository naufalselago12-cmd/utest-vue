<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nilai2 extends Model
{
    protected $table = 'tbl_nilai_2';
    protected $primaryKey = 'id_nilai';
    public $timestamps = false;

    protected $fillable = [
        'id_user', 'benar', 'salah', 'kosong', 'score', 'tanggal', 'keterangan', 'waktu',
    ];
}
