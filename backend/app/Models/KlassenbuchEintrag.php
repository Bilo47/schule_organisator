<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlassenbuchEintrag extends Model
{
    protected $table = 'klassenbuch_eintraege';

    protected $fillable = ['klasse_id', 'datum', 'stunde', 'fach_id', 'lehrkraft_id', 'thema', 'hausaufgaben'];

    protected $casts = ['datum' => 'date:Y-m-d', 'stunde' => 'integer'];

    public function fach(): BelongsTo
    {
        return $this->belongsTo(Fach::class);
    }

    public function lehrkraft(): BelongsTo
    {
        return $this->belongsTo(Lehrkraft::class);
    }

    public function fehlzeiten(): HasMany
    {
        return $this->hasMany(Fehlzeit::class);
    }
}
