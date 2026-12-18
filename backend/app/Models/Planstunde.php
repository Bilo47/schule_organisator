<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Eine Stunde im fertigen Plan: welcher Unterricht an welchem Wochentag, in welcher Stunde, in welchem Raum. */
class Planstunde extends Model
{
    protected $table = 'planstunden';

    public $timestamps = false;

    protected $fillable = ['unterricht_id', 'raum_id', 'tag', 'stunde'];

    protected $casts = ['tag' => 'integer', 'stunde' => 'integer'];

    public function stundenplan(): BelongsTo
    {
        return $this->belongsTo(Stundenplan::class);
    }

    public function unterricht(): BelongsTo
    {
        return $this->belongsTo(Unterricht::class);
    }

    public function raum(): BelongsTo
    {
        return $this->belongsTo(Raum::class);
    }
}
