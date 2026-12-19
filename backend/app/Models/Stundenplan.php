<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stundenplan extends Model
{
    public const WARTET = 'wartet';

    public const RECHNET = 'rechnet';

    public const FERTIG = 'fertig';

    public const FEHLER = 'fehler';

    /** Der Solver hat nicht alle Wochenstunden untergebracht. */
    public const UNVOLLSTAENDIG = 'unvollstaendig';

    protected $table = 'stundenplaene';

    protected $fillable = ['status', 'aktiv', 'machbar', 'score', 'harte_verstoesse', 'weiche_strafpunkte',
        'rechenzeit_sekunden', 'fehlermeldung', 'nicht_verplant', 'regelverstoesse'];

    protected $casts = ['aktiv' => 'boolean', 'machbar' => 'boolean', 'regelverstoesse' => 'array'];

    public function schule(): BelongsTo
    {
        return $this->belongsTo(Schule::class);
    }

    public function planstunden(): HasMany
    {
        return $this->hasMany(Planstunde::class);
    }
}
