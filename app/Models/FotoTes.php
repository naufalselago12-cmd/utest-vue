<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FotoTes extends Model
{
    protected $table = 'tbl_foto_tes';
    public $timestamps = false;

    protected $fillable = [
        'id_user', 'foto_tes1', 'foto_tes2', 'foto_tes3', 'foto_tes4',
    ];
}
