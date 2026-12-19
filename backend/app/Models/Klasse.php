<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Klasse extends Model
{
    protected $table = 'klassen';

    protected $fillable = ['name', 'benachrichtigung_email'];

    public function schule(): BelongsTo
    {
        return $this->belongsTo(Schule::class);
    }

    public function schueler(): HasMany
    {
        return $this->hasMany(Schueler::class);
    }
}
