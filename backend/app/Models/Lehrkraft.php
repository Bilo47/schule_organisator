<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lehrkraft extends Model
{
    protected $table = 'lehrkraefte';

    protected $fillable = ['kuerzel', 'vorname', 'nachname', 'email', 'soll_stunden'];

    protected $casts = ['soll_stunden' => 'float'];

    public function schule(): BelongsTo
    {
        return $this->belongsTo(Schule::class);
    }

    public function faecher(): BelongsToMany
    {
        return $this->belongsToMany(Fach::class, 'fach_lehrkraft');
    }

    public function sperrzeiten(): HasMany
    {
        return $this->hasMany(Sperrzeit::class);
    }

    public function abwesenheiten(): HasMany
    {
        return $this->hasMany(Abwesenheit::class);
    }

    public function getNameAttribute(): string
    {
        return "{$this->vorname} {$this->nachname}";
    }
}
