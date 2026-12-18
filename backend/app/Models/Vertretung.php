<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Eine vertretene oder ausgefallene Stunde an einem bestimmten Datum.
 * Wird nur "weich" gelöscht, damit die Abrechnung nachvollziehbar bleibt.
 */
class Vertretung extends Model
{
    use SoftDeletes;

    public const VERTRETUNG = 'vertretung';

    public const AUSFALL = 'ausfall';

    protected $table = 'vertretungen';

    protected $fillable = ['planstunde_id', 'datum', 'lehrkraft_id', 'vertretung_lehrkraft_id', 'art', 'bemerkung',
        'benachrichtigt_am'];

    protected $casts = ['datum' => 'date:Y-m-d', 'benachrichtigt_am' => 'datetime'];

    public function planstunde(): BelongsTo
    {
        return $this->belongsTo(Planstunde::class);
    }

    public function lehrkraft(): BelongsTo
    {
        return $this->belongsTo(Lehrkraft::class);
    }

    public function vertretungLehrkraft(): BelongsTo
    {
        return $this->belongsTo(Lehrkraft::class, 'vertretung_lehrkraft_id');
    }
}
