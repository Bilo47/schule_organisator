<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Fach extends Model
{
    protected $table = 'faecher';

    protected $fillable = ['kuerzel', 'name', 'raumart'];

    public function schule(): BelongsTo
    {
        return $this->belongsTo(Schule::class);
    }

    public function lehrkraefte(): BelongsToMany
    {
        return $this->belongsToMany(Lehrkraft::class, 'fach_lehrkraft');
    }
}
