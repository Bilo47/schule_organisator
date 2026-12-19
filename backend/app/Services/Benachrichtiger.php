<?php

namespace App\Services;

use App\Models\Benachrichtigung;
use App\Models\Schule;

/**
 * Legt In-App-Benachrichtigungen an. Empfänger werden über die Zugänge der Schule gefunden,
 * also nur Personen, die an genau dieser Schule eine Rolle haben.
 */
class Benachrichtiger
{
    /** An die Person(en), deren Zugang mit dieser Lehrkraft verknüpft ist. */
    public function anLehrkraft(Schule $schule, ?int $lehrkraftId, string $art, string $titel, ?string $text = null,
        ?string $seite = null, ?string $ausser = null): void
    {
        if ($lehrkraftId === null) {
            return;
        }
        $namen = $schule->zugaenge()->where('lehrkraft_id', $lehrkraftId)->pluck('benutzername');
        $this->an($schule, $namen->all(), $art, $titel, $text, $seite, $ausser);
    }

    /** An alle mit einer dieser Rollen an der Schule. */
    public function anRollen(Schule $schule, array $rollen, string $art, string $titel, ?string $text = null,
        ?string $seite = null, ?string $ausser = null): void
    {
        $namen = $schule->zugaenge()->whereIn('rolle', $rollen)->pluck('benutzername');
        $this->an($schule, $namen->all(), $art, $titel, $text, $seite, $ausser);
    }

    /** @param string[] $benutzernamen */
    private function an(Schule $schule, array $benutzernamen, string $art, string $titel, ?string $text, ?string $seite, ?string $ausser): void
    {
        $jetzt = now();
        $zeilen = collect($benutzernamen)->unique()->reject(fn ($n) => $n === $ausser)->map(fn ($n) => [
            'schule_id' => $schule->id,
            'benutzername' => $n,
            'art' => $art,
            'titel' => mb_substr($titel, 0, 255),
            'text' => $text === null ? null : mb_substr($text, 0, 255),
            'seite' => $seite,
            'created_at' => $jetzt,
            'updated_at' => $jetzt,
        ])->values()->all();

        if ($zeilen !== []) {
            Benachrichtigung::insert($zeilen);
        }
    }
}
