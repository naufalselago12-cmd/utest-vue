<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'tbl_user';
    protected $primaryKey = 'id_user';
    public $timestamps = false;

    protected $fillable = [
        'username',
        'password',
        'nama',
        'tgl_lahir',
        'jk',
        'email',
        'telp',
        'alamat',
        'statusaktif',
        'stat_tes',
        'level',
    ];

    protected $hidden = [
        'password',
    ];
}
