<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Planstunde;
use App\Models\Schule;
use App\Models\Vertretung;
use Illuminate\Http\Request;

/**
 * "Mein Tag" der Lehrkraft: eigene Stunden und übernommene Vertretungen eines Tages,
 * jeweils mit Zeit, Raum und ob das Klassenbuch schon ausgefüllt ist.
 * Immer nur für die eigene Lehrkraft, nie für andere (Rollenkonzept).
 */
class MeinTagController extends Controller
{
    public function __invoke(Request $request, Schule $schule, Benutzer $benutzer)
    {
        $request->validate(['datum' => ['nullable', 'date_format:Y-m-d']]);
        $datum = $request->filled('datum') ? $request->date('datum') : today();
        $lehrkraftId = $benutzer->lehrkraftIdAn($schule);
        if ($lehrkraftId === null) {
            return response()->json(['message' => 'Dein Zugang ist noch keiner Lehrkraft zugeordnet.'], 403);
        }

        $tag = $datum->dayOfWeekIso;
        $plan = $schule->aktiverStundenplan;
        $mit = ['unterricht.klasse:id,name', 'unterricht.fach:id,kuerzel,name', 'unterricht.lehrkraft:id,kuerzel,vorname,nachname', 'raum:id,name'];

        $vertretungenHeute = $schule->vertretungen()->whereDate('datum', $datum)
            ->with('vertretungLehrkraft:id,kuerzel,vorname,nachname')->get()->keyBy('planstunde_id');

        $eigene = $plan && $tag <= $schule->tage_pro_woche
            ? $plan->planstunden()->where('tag', $tag)
                ->whereHas('unterricht', fn ($q) => $q->where('lehrkraft_id', $lehrkraftId))->with($mit)->get()
            : collect();
        $uebernommen = $vertretungenHeute->where('vertretung_lehrkraft_id', $lehrkraftId)
            ->map(fn (Vertretung $v) => $v->planstunde()->with($mit)->first())->filter();

        $klassenbuch = $schule->klassenbuchEintraege()->whereDate('datum', $datum)
            ->whereIn('klasse_id', $eigene->merge($uebernommen)->map(fn ($p) => $p->unterricht->klasse_id)->unique())
            ->with('fehlzeiten:id,klassenbuch_eintrag_id,schueler_id')
            ->get(['id', 'klasse_id', 'stunde', 'thema', 'hausaufgaben'])
            ->keyBy(fn ($e) => $e->klasse_id.'-'.$e->stunde);

        $abwesend = $schule->abwesenheiten()->where('lehrkraft_id', $lehrkraftId)
            ->whereDate('von', '<=', $datum)->whereDate('bis', '>=', $datum)->exists();
        $zeitraster = config('schule.zeitraster');
        $jetzt = now();
        $eintrag = function (Planstunde $p, bool $istVertretung) use ($vertretungenHeute, $klassenbuch, $zeitraster, $datum, $jetzt, $abwesend) {
            $regelung = $vertretungenHeute->get($p->id);
            [$beginn, $ende] = $zeitraster[$p->stunde] ?? [null, null];
            $status = match (true) {
                $istVertretung => null,
                $regelung?->art === Vertretung::AUSFALL => 'entfaellt',
                $regelung !== null => 'vertreten',
                // Selbst abwesend, aber die Stunde ist noch nicht geregelt.
                $abwesend => 'ungeregelt',
                default => null,
            };
            $endeZeit = $ende ? $datum->copy()->setTimeFromTimeString($ende) : $datum->copy()->endOfDay();
            $eintragImBuch = $klassenbuch->get($p->unterricht->klasse_id.'-'.$p->stunde);
            // Fehlende nur als Schüler-IDs, ohne Grund (#121).
            $buch = $eintragImBuch ? [
                'id' => $eintragImBuch->id,
                'thema' => $eintragImBuch->thema,
                'hausaufgaben' => $eintragImBuch->hausaufgaben,
                'fehlende_schueler' => $eintragImBuch->fehlzeiten->pluck('schueler_id')->values(),
            ] : null;

            return [
                'planstunde_id' => $p->id,
                'stunde' => $p->stunde,
                'beginn' => $beginn,
                'ende' => $ende,
                'klasse' => $p->unterricht->klasse,
                'fach' => $p->unterricht->fach,
                'raum' => $p->raum,
                'art' => $istVertretung ? 'vertretung' : 'unterricht',
                // Bei Vertretung: für wen. Bei eigener Stunde: wer sie übernimmt.
                'fuer' => $istVertretung ? $p->unterricht->lehrkraft->name : null,
                'vertreten_durch' => $status === 'vertreten' ? $regelung->vertretungLehrkraft?->name : null,
                'status' => $status,
                'klassenbuch' => $buch,
                // Gehalten, vorbei und noch ohne Klassenbuch-Eintrag.
                'eintrag_offen' => $status === null && $buch === null && $endeZeit->lessThan($jetzt),
            ];
        };

        // toBase(): sonst bleibt eine leere Liste eine Eloquent-Collection, die beim Zusammenführen Modelle erwartet.
        $stunden = $eigene->toBase()->map(fn ($p) => $eintrag($p, false))
            ->merge($uebernommen->toBase()->map(fn ($p) => $eintrag($p, true)))
            ->sortBy('stunde')->values();

        // Als Datumstext vergleichen: so klappt es in PostgreSQL und SQLite gleich.
        $monat = [$datum->copy()->startOfMonth()->format('Y-m-d'), $datum->copy()->endOfMonth()->format('Y-m-d')];
        $imMonat = fn () => $schule->vertretungen()->whereBetween('datum', $monat);

        return [
            'datum' => $datum->format('Y-m-d'),
            'abwesend' => $abwesend,
            'stunden' => $stunden,
            'zusatzstunden_im_monat' => $imMonat()->where('vertretung_lehrkraft_id', $lehrkraftId)->count(),
            'ausgefallen_im_monat' => $imMonat()->where('lehrkraft_id', $lehrkraftId)->count(),
            'offene_eintraege' => $stunden->where('eintrag_offen', true)->count(),
            // Beginn jeder Stunde, damit die Oberfläche auch Freistunden mit Uhrzeit zeigen kann.
            'zeitraster' => collect($zeitraster)->map(fn ($z) => $z[0]),
        ];
    }
}
