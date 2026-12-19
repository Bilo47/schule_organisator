<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Eine Leistung eines Schülers. Für Schüler erst sichtbar, wenn freigegeben_am gesetzt ist. */
class Note extends Model
{
    public const ARTEN = ['klassenarbeit', 'test', 'muendlich', 'sonstiges'];

    protected $table = 'noten';

    protected $fillable = ['schueler_id', 'fach_id', 'lehrkraft_id', 'art', 'bezeichnung', 'note', 'datum', 'freigegeben_am'];

    protected $casts = ['datum' => 'date:Y-m-d', 'note' => 'integer', 'freigegeben_am' => 'datetime'];

    public function schueler(): BelongsTo
    {
        return $this->belongsTo(Schueler::class);
    }

    public function fach(): BelongsTo
    {
        return $this->belongsTo(Fach::class);
    }

    public function lehrkraft(): BelongsTo
    {
        return $this->belongsTo(Lehrkraft::class);
    }
}
