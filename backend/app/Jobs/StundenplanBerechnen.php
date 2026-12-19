<?php

namespace App\Jobs;

use App\Models\Stundenplan;
use App\Services\Benachrichtiger;
use App\Services\SolverClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Läuft in der eigenen Warteschlange "solver": schickt die Daten an den Solver und speichert den Plan.
 * Ein eigener Worker für diese Warteschlange sorgt dafür, dass Mails und Plan-Jobs sich nicht blockieren (#78).
 */
class StundenplanBerechnen implements ShouldQueue
{
    use Queueable;

    /** Wiederholungen nur, wenn der Solver ausgelastet ist (503); jeder echte Fehler beendet den Job sofort. */
    public int $tries = 20;

    public int $maxExceptions = 1;

    public function __construct(public Stundenplan $stundenplan)
    {
        $this->onQueue('solver');
        $this->timeout = (int) config('services.solver.sekunden') + 60;
    }

    public function handle(SolverClient $solver): void
    {
        $plan = $this->stundenplan;
        $schule = $plan->schule;
        $plan->update(['status' => Stundenplan::RECHNET]);
        $start = microtime(true);
        $anfrage = $solver->anfrage($schule);
        try {
            $ergebnis = $solver->berechne($anfrage);
        } catch (RequestException $e) {
            if ($e->response->status() !== 503) {
                throw $e;
            }
            // Alle Rechenplätze belegt: in 30 Sekunden erneut einreihen (#74, #78).
            $plan->update(['status' => Stundenplan::WARTET]);
            $this->release(30);

            return;
        }

        // Vollständigkeit prüfen (#80): jede Wochenstunde muss einen Platz bekommen haben.
        $soll = collect($anfrage['unterrichte'])->sum('wochenstunden');
        $nichtVerplant = max(0, $soll - count($ergebnis['zuordnungen']));

        DB::transaction(function () use ($plan, $schule, $ergebnis, $start, $nichtVerplant) {
            $plan->planstunden()->createMany(collect($ergebnis['zuordnungen'])->map(function ($z) {
                [$tag, $stunde] = SolverClient::tagUndStunde($z['zeitslotId']);

                return ['unterricht_id' => $z['unterrichtId'], 'raum_id' => $z['raumId'], 'tag' => $tag, 'stunde' => $stunde];
            })->all());

            $vollstaendig = $nichtVerplant === 0;
            // Der erste machbare und vollständige Plan wird automatisch aktiv.
            $aktivieren = $vollstaendig && $ergebnis['machbar'] && ! $schule->stundenplaene()->where('aktiv', true)->exists();

            $plan->update([
                'status' => $vollstaendig ? Stundenplan::FERTIG : Stundenplan::UNVOLLSTAENDIG,
                'machbar' => $ergebnis['machbar'] && $vollstaendig,
                'score' => $ergebnis['score'],
                'harte_verstoesse' => $ergebnis['harteVerstoesse'],
                'weiche_strafpunkte' => $ergebnis['weicheStrafpunkte'],
                'regelverstoesse' => $ergebnis['regelverstoesse'] ?? [],
                'nicht_verplant' => $nichtVerplant,
                'rechenzeit_sekunden' => (int) round(microtime(true) - $start),
                'aktiv' => $aktivieren,
            ]);
        });

        app(Benachrichtiger::class)->anRollen($schule, ['stundenplaner'], 'plan_fertig',
            $plan->machbar ? 'Neuer Stundenplan ist fertig' : 'Stundenplan fertig, aber mit Konflikten',
            $plan->aktiv ? 'Er wurde automatisch aktiviert.' : 'Bitte prüfen und aktivieren.', 'stundenplan');
    }

    public function failed(?Throwable $fehler): void
    {
        // Technische Details nur ins Log, der Schule eine verständliche Meldung (#81).
        Log::error('Planberechnung fehlgeschlagen', ['stundenplan' => $this->stundenplan->id, 'fehler' => $fehler?->getMessage()]);
        $this->stundenplan->update([
            'status' => Stundenplan::FEHLER,
            'fehlermeldung' => 'Der Stundenplan-Generator ist gerade nicht erreichbar oder hat einen Fehler gemeldet. Bitte später erneut versuchen.',
        ]);
        app(Benachrichtiger::class)->anRollen($this->stundenplan->schule, ['stundenplaner'], 'plan_fehler',
            'Stundenplan konnte nicht erstellt werden', 'Bitte später erneut versuchen.', 'stundenplan');
    }
}
