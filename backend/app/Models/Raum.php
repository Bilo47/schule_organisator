<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Raum extends Model
{
    protected $table = 'raeume';

    protected $fillable = ['name', 'raumart'];
}
