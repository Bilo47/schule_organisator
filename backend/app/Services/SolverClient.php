<?php

namespace App\Services;

use App\Models\Schule;
use Illuminate\Support\Facades\Http;

/**
 * Spricht mit dem Java-Solver-Dienst (Ordner solver/).
 * Schickt Zeitraster, Räume, Stundentafel und Sperrzeiten und bekommt pro Wochenstunde Zeit und Raum zurück.
 */
class SolverClient
{
    /** Zeitslot-Kennung, aus der sich Tag und Stunde wieder ablesen lassen: Tag 2, Stunde 3 wird 203. */
    public static function zeitslotId(int $tag, int $stunde): int
    {
        return $tag * 100 + $stunde;
    }

    /** @return array{0:int,1:int} [tag, stunde] */
    public static function tagUndStunde(int $zeitslotId): array
    {
        return [intdiv($zeitslotId, 100), $zeitslotId % 100];
    }

    public function anfrage(Schule $schule, int $sekunden): array
    {
        $zeitslots = [];
        for ($tag = 1; $tag <= $schule->tage_pro_woche; $tag++) {
            for ($stunde = 1; $stunde <= $schule->stunden_pro_tag; $stunde++) {
                $zeitslots[] = ['id' => self::zeitslotId($tag, $stunde), 'tag' => $tag, 'stunde' => $stunde];
            }
        }

        $lehrkraefte = $schule->lehrkraefte()->with('sperrzeiten')->get();

        return [
            'zeitslots' => $zeitslots,
            'raeume' => $schule->raeume()->get(['id', 'name'])->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->all(),
            'unterrichte' => $schule->unterrichte()->get()->map(fn ($u) => [
                'id' => $u->id,
                'klasseId' => $u->klasse_id,
                'fachId' => $u->fach_id,
                'lehrkraftId' => $u->lehrkraft_id,
                'wochenstunden' => $u->wochenstunden,
            ])->all(),
            'sperrzeiten' => $lehrkraefte->flatMap(fn ($l) => $l->sperrzeiten->map(fn ($s) => [
                'lehrkraftId' => $l->id,
                'zeitslotId' => self::zeitslotId($s->tag, $s->stunde),
            ]))->values()->all(),
            'sekundenLimit' => $sekunden,
        ];
    }

    /** Rechnet einen Plan. Wirft eine Exception, wenn der Dienst nicht erreichbar ist oder einen Fehler meldet. */
    public function berechne(array $anfrage): array
    {
        return Http::baseUrl(config('services.solver.url'))
            ->timeout($anfrage['sekundenLimit'] + 30)
            ->acceptJson()
            ->post('/api/plan', $anfrage)
            ->throw()
            ->json();
    }
}
