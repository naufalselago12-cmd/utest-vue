<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanTes extends Model
{
    protected $table = 'tbl_pengaturan_tes';
    public $timestamps = false;

    protected $fillable = [
        'nama_tes', 'waktu_12', 'waktu_2', 'waktu_3', 'waktu_4', 'nilai_min', 'peraturan',
    ];
}
