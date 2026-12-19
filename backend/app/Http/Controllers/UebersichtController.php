<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Schule;
use App\Models\Stundenplan;
use App\Models\Vertretung;
use App\Services\VertretungsPlaner;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Startseite der Verwaltung (Schulleitung, Stundenplaner, Sekretariat, Schul-Admin):
 * Kennzahlen des Tages, Vertretungen heute, Aufgaben, Abwesende und automatisch versendete Nachrichten.
 * Gründe für Abwesenheiten gibt es nicht (Entscheidung 19.12.2026), also auch hier nicht.
 */
class UebersichtController extends Controller
{
    public function __invoke(Request $request, Schule $schule, Benutzer $benutzer, VertretungsPlaner $planer)
    {
        $request->validate(['datum' => ['nullable', 'date_format:Y-m-d']]);
        $datum = $request->filled('datum') ? $request->date('datum') : today();
        $rollen = $benutzer->rollenAn($schule);
        $darf = fn (string $aktion) => $rollen->intersect(config('rechte.aktionen')[$aktion])->isNotEmpty();

        $bedarf = $planer->bedarf($schule, $datum, mitVorschlaegen: false);
        $offen = $bedarf->whereNull('vertretung');

        $abwesend = $schule->abwesenheiten()
            ->whereDate('von', '<=', $datum)->whereDate('bis', '>=', $datum)
            ->with('lehrkraft:id,kuerzel,vorname,nachname')->orderBy('bis')->get()
            ->unique('lehrkraft_id')->values();

        $plan = $schule->aktiverStundenplan;
        $laeuft = $schule->stundenplaene()->whereIn('status', [Stundenplan::WARTET, Stundenplan::RECHNET])->exists();

        return [
            'datum' => $datum->format('Y-m-d'),
            'kennzahlen' => [
                'vertretungen' => $bedarf->count(),
                'offen' => $offen->count(),
                'abwesend' => $abwesend->count(),
                'lehrkraefte' => $schule->lehrkraefte()->count(),
                'ausfallquote' => $this->ausfallquote($schule, $datum),
                'ausfallquote_vorwoche' => $this->ausfallquote($schule, $datum->copy()->subWeek()),
            ],
            'stundenplan' => [
                'aktiv' => $plan ? [
                    'id' => $plan->id,
                    'machbar' => (bool) $plan->machbar,
                    'harte_verstoesse' => $plan->harte_verstoesse,
                    'erstellt_am' => $plan->created_at?->toIso8601String(),
                ] : null,
                'berechnung_laeuft' => $laeuft,
            ],
            'vertretungen' => $bedarf->map(fn ($b) => [
                'planstunde' => $b['planstunde'],
                'vertretung' => $b['vertretung'],
            ])->values(),
            'abwesend' => $abwesend->map(fn ($a) => [
                'lehrkraft' => $a->lehrkraft,
                'von' => $a->von->format('Y-m-d'),
                'bis' => $a->bis->format('Y-m-d'),
            ]),
            'aufgaben' => $this->aufgaben($schule, $datum, $offen, $plan, $laeuft, $darf),
            'versendet' => $schule->vertretungen()->whereNotNull('benachrichtigt_am')->whereDate('datum', $datum)
                ->with(['planstunde.unterricht.klasse:id,name', 'planstunde.unterricht.fach:id,kuerzel,name'])
                ->latest('benachrichtigt_am')->limit(10)->get()
                ->map(fn (Vertretung $v) => [
                    'zeit' => $v->benachrichtigt_am->toIso8601String(),
                    'klasse' => $v->planstunde->unterricht->klasse->name,
                    'text' => $v->planstunde->stunde.'. Stunde '.$v->planstunde->unterricht->fach->name
                        .($v->art === Vertretung::AUSFALL ? ' entfällt' : ' wird vertreten'),
                ]),
        ];
    }

    /**
     * Anteil ausgefallener Stunden in der Woche des Datums (Montag bis Sonntag) an allen Plan-Stunden der Woche.
     * Ohne aktiven Plan gibt es keine Quote.
     */
    private function ausfallquote(Schule $schule, Carbon $datum): ?float
    {
        $plan = $schule->aktiverStundenplan;
        $wochenstunden = $plan?->planstunden()->count() ?? 0;
        if ($wochenstunden === 0) {
            return null;
        }
        $ausfaelle = $schule->vertretungen()->where('art', Vertretung::AUSFALL)
            ->whereBetween('datum', [$datum->copy()->startOfWeek()->format('Y-m-d'), $datum->copy()->endOfWeek()->format('Y-m-d')])
            ->count();

        return round($ausfaelle / $wochenstunden * 100, 1);
    }

    /** "Heute zu erledigen": nur Aufgaben, die die Rolle auch erledigen oder einsehen darf. */
    private function aufgaben(Schule $schule, Carbon $datum, $offen, ?Stundenplan $plan, bool $laeuft, callable $darf): array
    {
        $aufgaben = [];

        if ($offen->isNotEmpty()) {
            $stunden = $offen->map(fn ($b) => $b['planstunde']->stunde)->unique()->sort()->values();
            $namen = $offen->map(fn ($b) => $b['planstunde']->unterricht->lehrkraft->name)->unique()->values();
            $aufgaben[] = [
                'art' => 'vertretung_offen',
                'dringend' => true,
                'titel' => $offen->count() === 1 ? '1 Vertretung offen' : $offen->count().' Vertretungen offen',
                'text' => self::aufzaehlen($stunden->map(fn ($s) => "$s.")->all()).' Stunde, '.self::aufzaehlen($namen->all()),
                'seite' => 'vertretung',
                'knopf' => $darf('vertretung.aendern') ? 'Lösen' : 'Ansehen',
            ];
        }

        if (! $plan && ! $laeuft && $darf('stundenplan.erstellen')) {
            $aufgaben[] = [
                'art' => 'kein_plan',
                'dringend' => false,
                'titel' => 'Noch kein aktiver Stundenplan',
                'text' => 'Plan automatisch erstellen und aktivieren',
                'seite' => 'stundenplan',
                'knopf' => 'Erstellen',
            ];
        }

        if ($darf('abrechnung.lesen')) {
            $vormonat = $datum->copy()->startOfMonth()->subMonth();
            $anzahl = $schule->vertretungen()->whereNotNull('vertretung_lehrkraft_id')
                ->whereBetween('datum', [$vormonat->format('Y-m-d'), $vormonat->copy()->endOfMonth()->format('Y-m-d')])
                ->distinct()->count('vertretung_lehrkraft_id');
            if ($anzahl > 0) {
                $aufgaben[] = [
                    'art' => 'mehrarbeit',
                    'dringend' => false,
                    'titel' => 'Mehrarbeit '.$vormonat->locale('de')->isoFormat('MMMM'),
                    'text' => ($anzahl === 1 ? '1 Lehrkraft' : "$anzahl Lehrkräfte").' mit Zusatzstunden',
                    'seite' => 'abrechnung',
                    'knopf' => 'Prüfen',
                ];
            }
        }

        return $aufgaben;
    }

    /** ["3.", "4."] wird "3. und 4.", drei Teile "a, b und c". */
    private static function aufzaehlen(array $teile): string
    {
        if (count($teile) <= 1) {
            return implode('', $teile);
        }
        $letzter = array_pop($teile);

        return implode(', ', $teile).' und '.$letzter;
    }
}
