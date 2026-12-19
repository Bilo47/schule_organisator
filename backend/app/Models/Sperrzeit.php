<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sperrzeit extends Model
{
    protected $table = 'sperrzeiten';

    public $timestamps = false;

    protected $fillable = ['tag', 'stunde'];

    protected $casts = ['tag' => 'integer', 'stunde' => 'integer'];
}
