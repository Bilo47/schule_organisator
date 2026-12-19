<?php

namespace App\Http\Controllers;

use App\Models\Fehlzeit;
use App\Models\KlassenbuchEintrag;
use App\Models\Note;
use App\Models\Planstunde;
use App\Models\Schueler;
use App\Models\Vertretung;
use Illuminate\Http\Request;

/**
 * Schmale API für die Schüler-App (#107): /api/me/...
 * Die Person kommt aus dem Token (Middleware "schueler"), nie aus einem Parameter.
 * Jede Antwort wird hier Feld für Feld gebaut, damit nichts mitkommt, was Schüler nicht sehen sollen
 * (keine anderen Schüler, keine E-Mail-Adressen oder Sollstunden von Lehrkräften, keine Abwesenheiten).
 */
class SchuelerAppController extends Controller
{
    private function ich(Request $request): Schueler
    {
        return Schueler::with(['klasse:id,name', 'schule'])->findOrFail($request->attributes->get('schueler_id'));
    }

    public function stundenplan(Request $request)
    {
        $ich = $this->ich($request);
        $plan = $ich->schule->aktiverStundenplan;
        $stunden = $plan ? $plan->planstunden()
            ->whereHas('unterricht', fn ($q) => $q->where('klasse_id', $ich->klasse_id))
            ->with(['unterricht.fach:id,kuerzel,name', 'unterricht.lehrkraft:id,kuerzel,nachname', 'raum:id,name'])
            ->orderBy('tag')->orderBy('stunde')
            ->get() : collect();

        return [
            'schule' => [
                'name' => $ich->schule->name,
                'tage_pro_woche' => $ich->schule->tage_pro_woche,
                'stunden_pro_tag' => $ich->schule->stunden_pro_tag,
            ],
            'schueler' => ['vorname' => $ich->vorname, 'nachname' => $ich->nachname, 'klasse' => $ich->klasse->name],
            'plan_vorhanden' => $plan !== null,
            'stunden' => $stunden->map(fn (Planstunde $p) => [
                'planstunde_id' => $p->id,
                'tag' => $p->tag,
                'stunde' => $p->stunde,
                'fach' => ['kuerzel' => $p->unterricht->fach->kuerzel, 'name' => $p->unterricht->fach->name],
                'lehrkraft' => ['kuerzel' => $p->unterricht->lehrkraft->kuerzel, 'nachname' => $p->unterricht->lehrkraft->nachname],
                'raum' => $p->raum?->name,
            ])->values(),
        ];
    }

    /** Eingetragene Vertretungen und Ausfälle der eigenen Klasse, Standard: heute und die nächsten 13 Tage. */
    public function vertretungen(Request $request)
    {
        $request->validate(['von' => ['nullable', 'date_format:Y-m-d'], 'bis' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:von']]);
        $ich = $this->ich($request);
        $von = $request->filled('von') ? $request->date('von') : today();
        $bis = $request->filled('bis') ? $request->date('bis') : $von->copy()->addDays(13);
        if ($von->diffInDays($bis) > 62) {
            $bis = $von->copy()->addDays(62);
        }
        $plan = $ich->schule->aktiverStundenplan;
        if (! $plan) {
            return [];
        }

        return $ich->schule->vertretungen()
            ->whereDate('datum', '>=', $von)->whereDate('datum', '<=', $bis)
            ->whereHas('planstunde', fn ($q) => $q->where('stundenplan_id', $plan->id)
                ->whereHas('unterricht', fn ($u) => $u->where('klasse_id', $ich->klasse_id)))
            ->with(['planstunde.unterricht.fach:id,kuerzel,name', 'planstunde.raum:id,name', 'vertretungLehrkraft:id,kuerzel,nachname'])
            ->orderBy('datum')
            ->get()
            ->sortBy(fn (Vertretung $v) => [$v->datum->format('Y-m-d'), $v->planstunde->stunde])
            ->map(fn (Vertretung $v) => [
                'datum' => $v->datum->format('Y-m-d'),
                'tag' => $v->planstunde->tag,
                'stunde' => $v->planstunde->stunde,
                'planstunde_id' => $v->planstunde_id,
                'fach' => ['kuerzel' => $v->planstunde->unterricht->fach->kuerzel, 'name' => $v->planstunde->unterricht->fach->name],
                'art' => $v->art,
                'vertretung' => $v->vertretungLehrkraft
                    ? ['kuerzel' => $v->vertretungLehrkraft->kuerzel, 'nachname' => $v->vertretungLehrkraft->nachname]
                    : null,
                'raum' => $v->planstunde->raum?->name,
            ])->values();
    }

    public function fehlzeiten(Request $request)
    {
        $ich = $this->ich($request);
        $liste = $ich->fehlzeiten()->with('klassenbuchEintrag.fach:id,kuerzel,name')
            ->orderByDesc('datum')->orderBy('stunde')->get();

        return [
            'stunden' => $liste->count(),
            'entschuldigt' => $liste->where('entschuldigt', true)->count(),
            'unentschuldigt' => $liste->where('entschuldigt', false)->count(),
            'liste' => $liste->map(fn (Fehlzeit $f) => [
                'datum' => $f->datum->format('Y-m-d'),
                'stunde' => $f->stunde,
                'fach' => $f->klassenbuchEintrag?->fach?->kuerzel,
                'entschuldigt' => $f->entschuldigt,
            ])->values(),
        ];
    }

    /** Hausaufgaben der eigenen Klasse aus dem Klassenbuch, aus den letzten 14 Tagen. */
    public function hausaufgaben(Request $request)
    {
        $ich = $this->ich($request);

        return $ich->schule->klassenbuchEintraege()
            ->where('klasse_id', $ich->klasse_id)
            ->whereNotNull('hausaufgaben')->where('hausaufgaben', '!=', '')
            ->whereDate('datum', '>=', today()->subDays(14))
            ->with('fach:id,kuerzel,name')
            ->orderByDesc('datum')->orderByDesc('stunde')
            ->limit(20)
            ->get()
            ->map(fn (KlassenbuchEintrag $e) => [
                'datum' => $e->datum->format('Y-m-d'),
                'stunde' => $e->stunde,
                'fach' => $e->fach ? ['kuerzel' => $e->fach->kuerzel, 'name' => $e->fach->name] : null,
                'hausaufgaben' => $e->hausaufgaben,
            ])->values();
    }

    /** Nur freigegebene Noten. */
    public function noten(Request $request)
    {
        return $this->ich($request)->noten()
            ->whereNotNull('freigegeben_am')
            ->with('fach:id,kuerzel,name')
            ->orderByDesc('datum')
            ->get()
            ->map(fn (Note $n) => [
                'fach' => ['kuerzel' => $n->fach->kuerzel, 'name' => $n->fach->name],
                'art' => $n->art,
                'bezeichnung' => $n->bezeichnung,
                'note' => $n->note,
                'datum' => $n->datum->format('Y-m-d'),
            ])->values();
    }
}
