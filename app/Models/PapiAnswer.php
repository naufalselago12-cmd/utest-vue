<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PapiAnswer extends Model
{
    protected $table = 'papi_answer';
    public $timestamps = false;

    protected $fillable = ['id_user', 'val'];
}
