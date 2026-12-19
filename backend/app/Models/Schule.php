<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Schule extends Model
{
    protected $table = 'schulen';

    protected $fillable = ['name', 'schulnummer', 'tage_pro_woche', 'stunden_pro_tag'];

    protected $casts = ['tage_pro_woche' => 'integer', 'stunden_pro_tag' => 'integer'];

    /** Routen-Parameter unterhalb einer Schule und die Beziehung, über die sie gesucht werden. */
    private const KINDER = [
        'fach' => 'faecher',
        'lehrkraft' => 'lehrkraefte',
        'klasse' => 'klassen',
        'raum' => 'raeume',
        'unterricht' => 'unterrichte',
        'stundenplan' => 'stundenplaene',
        'abwesenheit' => 'abwesenheiten',
        'vertretung' => 'vertretungen',
        'zugang' => 'zugaenge',
        'schueler' => 'schueler',
        'fehlzeit' => 'fehlzeiten',
        'note' => 'noten',
    ];

    /**
     * Sucht z. B. /schulen/1/lehrkraefte/5 nur unter den Lehrkräften von Schule 1.
     * So kann keine Schule Daten einer anderen Schule abrufen oder ändern.
     */
    public function resolveChildRouteBinding($childType, $value, $field)
    {
        $beziehung = self::KINDER[$childType] ?? null;
        if ($beziehung === null) {
            return parent::resolveChildRouteBinding($childType, $value, $field);
        }

        return $this->{$beziehung}()->where($field ?? 'id', $value)->first();
    }

    public function faecher(): HasMany
    {
        return $this->hasMany(Fach::class);
    }

    public function lehrkraefte(): HasMany
    {
        return $this->hasMany(Lehrkraft::class);
    }

    public function klassen(): HasMany
    {
        return $this->hasMany(Klasse::class);
    }

    public function raeume(): HasMany
    {
        return $this->hasMany(Raum::class);
    }

    public function unterrichte(): HasMany
    {
        return $this->hasMany(Unterricht::class);
    }

    public function stundenplaene(): HasMany
    {
        return $this->hasMany(Stundenplan::class);
    }

    public function abwesenheiten(): HasMany
    {
        return $this->hasMany(Abwesenheit::class);
    }

    public function vertretungen(): HasMany
    {
        return $this->hasMany(Vertretung::class);
    }

    public function klassenbuchEintraege(): HasMany
    {
        return $this->hasMany(KlassenbuchEintrag::class);
    }

    public function zugaenge(): HasMany
    {
        return $this->hasMany(Zugang::class);
    }

    public function schueler(): HasMany
    {
        return $this->hasMany(Schueler::class);
    }

    public function fehlzeiten(): HasMany
    {
        return $this->hasMany(Fehlzeit::class);
    }

    public function noten(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function aktiverStundenplan(): HasOne
    {
        return $this->hasOne(Stundenplan::class)->where('aktiv', true);
    }
}
