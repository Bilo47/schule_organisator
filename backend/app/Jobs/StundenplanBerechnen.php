<?php

namespace App\Jobs;

use App\Models\Stundenplan;
use App\Services\SolverClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Läuft in der Warteschlange: schickt die Daten an den Solver und speichert den fertigen Plan. */
class StundenplanBerechnen implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Stundenplan $stundenplan)
    {
        $this->timeout = (int) config('services.solver.sekunden') + 60;
    }

    public function handle(SolverClient $solver): void
    {
        $plan = $this->stundenplan;
        $schule = $plan->schule;
        $plan->update(['status' => Stundenplan::RECHNET]);
        $start = microtime(true);

        $ergebnis = $solver->berechne($solver->anfrage($schule, (int) config('services.solver.sekunden')));

        DB::transaction(function () use ($plan, $schule, $ergebnis, $start) {
            $plan->planstunden()->createMany(collect($ergebnis['zuordnungen'])->map(function ($z) {
                [$tag, $stunde] = SolverClient::tagUndStunde($z['zeitslotId']);

                return ['unterricht_id' => $z['unterrichtId'], 'raum_id' => $z['raumId'], 'tag' => $tag, 'stunde' => $stunde];
            })->all());

            // Der erste machbare Plan wird automatisch aktiv, spätere muss die Schule selbst aktivieren.
            $aktivieren = $ergebnis['machbar'] && ! $schule->stundenplaene()->where('aktiv', true)->exists();

            $plan->update([
                'status' => Stundenplan::FERTIG,
                'machbar' => $ergebnis['machbar'],
                'score' => $ergebnis['score'],
                'harte_verstoesse' => $ergebnis['harteVerstoesse'],
                'weiche_strafpunkte' => $ergebnis['weicheStrafpunkte'],
                'rechenzeit_sekunden' => (int) round(microtime(true) - $start),
                'aktiv' => $aktivieren,
            ]);
        });
    }

    public function failed(?Throwable $fehler): void
    {
        $this->stundenplan->update([
            'status' => Stundenplan::FEHLER,
            'fehlermeldung' => 'Der Stundenplan-Generator ist nicht erreichbar oder hat einen Fehler gemeldet: '
                .($fehler?->getMessage() ?? 'unbekannt'),
        ]);
    }
}
