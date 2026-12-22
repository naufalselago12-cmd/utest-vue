<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscAnswer extends Model
{
    protected $table = 'disc_id_answer';
    public $timestamps = false;

    protected $fillable = ['id_user', 'type', 'val'];
}
