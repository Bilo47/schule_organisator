<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schueler extends Model
{
    protected $table = 'schueler';

    protected $fillable = ['klasse_id', 'vorname', 'nachname', 'kennung'];

    public function schule(): BelongsTo
    {
        return $this->belongsTo(Schule::class);
    }

    public function klasse(): BelongsTo
    {
        return $this->belongsTo(Klasse::class);
    }

    public function fehlzeiten(): HasMany
    {
        return $this->hasMany(Fehlzeit::class);
    }

    public function noten(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
