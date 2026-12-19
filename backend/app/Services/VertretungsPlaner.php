<?php

namespace App\Services;

use App\Models\Lehrkraft;
use App\Models\Planstunde;
use App\Models\Schule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Findet für ein Datum alle Stunden, die wegen Abwesenheit vertreten werden müssen,
 * und schlägt passende Vertretungen vor.
 */
class VertretungsPlaner
{
    /** @return Collection<int,int> IDs der Lehrkräfte, die an dem Tag abwesend sind */
    public function abwesendeLehrkraftIds(Schule $schule, Carbon $datum): Collection
    {
        return $schule->abwesenheiten()
            ->whereDate('von', '<=', $datum)
            ->whereDate('bis', '>=', $datum)
            ->pluck('lehrkraft_id')
            ->unique()
            ->values();
    }

    /**
     * Alle Stunden des aktiven Plans an diesem Datum, deren Lehrkraft fehlt, mit Vertretung und Vorschlägen.
     * Ohne Vorschläge (z. B. für die Übersicht) ist die Abfrage deutlich schneller.
     */
    public function bedarf(Schule $schule, Carbon $datum, bool $mitVorschlaegen = true): Collection
    {
        $plan = $schule->aktiverStundenplan;
        $tag = $datum->dayOfWeekIso;
        if (! $plan || $tag > $schule->tage_pro_woche) {
            return collect();
        }

        $abwesend = $this->abwesendeLehrkraftIds($schule, $datum);
        $vertretungen = $schule->vertretungen()->whereDate('datum', $datum)
            ->with('vertretungLehrkraft:id,kuerzel,vorname,nachname')->get()->keyBy('planstunde_id');

        return $plan->planstunden()
            ->where('tag', $tag)
            ->whereHas('unterricht', fn ($q) => $q->whereIn('lehrkraft_id', $abwesend))
            ->with(['unterricht.klasse:id,name', 'unterricht.fach:id,kuerzel,name', 'unterricht.lehrkraft:id,kuerzel,vorname,nachname', 'raum:id,name'])
            ->orderBy('stunde')
            ->get()
            ->map(fn (Planstunde $p) => [
                'planstunde' => $p,
                'vertretung' => $vertretungen->get($p->id),
                'vorschlaege' => $vertretungen->has($p->id) || ! $mitVorschlaegen ? [] : $this->vorschlaege($schule, $p, $datum, $abwesend),
            ]);
    }

    /**
     * Freie Lehrkräfte für eine Stunde, die besten zuerst:
     * erst wer das Fach unterrichten darf, dann wer im Monat bisher die wenigsten Zusatzstunden hat.
     */
    public function vorschlaege(Schule $schule, Planstunde $stunde, Carbon $datum, ?Collection $abwesend = null, ?int $limit = 5): array
    {
        $abwesend ??= $this->abwesendeLehrkraftIds($schule, $datum);
        $plan = $schule->aktiverStundenplan;

        $imUnterricht = $plan->planstunden()
            ->where('tag', $stunde->tag)->where('stunde', $stunde->stunde)
            ->join('unterrichte', 'unterrichte.id', '=', 'planstunden.unterricht_id')
            ->pluck('unterrichte.lehrkraft_id');

        $schonVertretend = $schule->vertretungen()->whereDate('datum', $datum)
            ->whereNotNull('vertretung_lehrkraft_id')
            ->whereHas('planstunde', fn ($q) => $q->where('stunde', $stunde->stunde))
            ->pluck('vertretung_lehrkraft_id');

        $zusatzImMonat = $schule->vertretungen()
            ->whereBetween('datum', [$datum->copy()->startOfMonth(), $datum->copy()->endOfMonth()])
            ->whereNotNull('vertretung_lehrkraft_id')
            ->selectRaw('vertretung_lehrkraft_id, count(*) as anzahl')
            ->groupBy('vertretung_lehrkraft_id')
            ->pluck('anzahl', 'vertretung_lehrkraft_id');

        $fachId = $stunde->unterricht->fach_id;

        return $schule->lehrkraefte()
            ->with(['faecher:id', 'sperrzeiten'])
            ->whereNotIn('id', $abwesend->merge($imUnterricht)->merge($schonVertretend))
            ->get()
            ->reject(fn (Lehrkraft $l) => $l->sperrzeiten->contains(fn ($s) => $s->tag === $stunde->tag && $s->stunde === $stunde->stunde))
            ->map(fn (Lehrkraft $l) => [
                'lehrkraft_id' => $l->id,
                'kuerzel' => $l->kuerzel,
                'name' => $l->name,
                'hat_fach' => $l->faecher->contains('id', $fachId),
                'zusatzstunden_im_monat' => (int) ($zusatzImMonat[$l->id] ?? 0),
            ])
            ->sortBy([['hat_fach', 'desc'], ['zusatzstunden_im_monat', 'asc'], ['kuerzel', 'asc']])
            ->when($limit, fn ($c) => $c->take($limit))
            ->values()
            ->all();
    }
}
