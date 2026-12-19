<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zugang extends Model
{
    protected $table = 'zugaenge';

    protected $fillable = ['benutzername', 'rolle', 'lehrkraft_id'];

    public function lehrkraft(): BelongsTo
    {
        return $this->belongsTo(Lehrkraft::class);
    }
}
