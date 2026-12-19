<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Unterricht extends Model
{
    protected $table = 'unterrichte';

    protected $fillable = ['klasse_id', 'fach_id', 'lehrkraft_id', 'wochenstunden'];

    protected $casts = ['wochenstunden' => 'integer'];

    public function klasse(): BelongsTo
    {
        return $this->belongsTo(Klasse::class);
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
