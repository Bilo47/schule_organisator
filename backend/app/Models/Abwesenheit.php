<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Abwesenheit extends Model
{
    public const GRUENDE = ['krank', 'fortbildung', 'klassenfahrt', 'sonstiges'];

    protected $table = 'abwesenheiten';

    protected $fillable = ['lehrkraft_id', 'von', 'bis', 'grund', 'bemerkung'];

    protected $casts = ['von' => 'date:Y-m-d', 'bis' => 'date:Y-m-d'];

    public function lehrkraft(): BelongsTo
    {
        return $this->belongsTo(Lehrkraft::class);
    }
}
