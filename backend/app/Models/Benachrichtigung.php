<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Eine In-App-Benachrichtigung für eine Person an einer Schule. Wird nach 90 Tagen gelöscht. */
class Benachrichtigung extends Model
{
    use MassPrunable;

    protected $table = 'benachrichtigungen';

    protected $fillable = ['benutzername', 'art', 'titel', 'text', 'seite', 'gelesen_am'];

    protected $casts = ['gelesen_am' => 'datetime'];

    protected $hidden = ['benutzername', 'schule_id', 'updated_at'];

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(90));
    }
}
