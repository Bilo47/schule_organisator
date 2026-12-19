<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ein Schüler hat in einer Klassenbuch-Stunde gefehlt. Ein Grund wird bewusst nicht gespeichert. */
class Fehlzeit extends Model
{
    protected $table = 'fehlzeiten';

    protected $fillable = ['schule_id', 'schueler_id', 'klassenbuch_eintrag_id', 'datum', 'stunde', 'entschuldigt'];

    protected $casts = ['datum' => 'date:Y-m-d', 'stunde' => 'integer', 'entschuldigt' => 'boolean'];

    public function schueler(): BelongsTo
    {
        return $this->belongsTo(Schueler::class);
    }

    public function klassenbuchEintrag(): BelongsTo
    {
        return $this->belongsTo(KlassenbuchEintrag::class);
    }
}
