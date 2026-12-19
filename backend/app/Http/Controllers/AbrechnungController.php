<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Monatsübersicht pro Lehrkraft: ausgefallene eigene Stunden und zusätzlich gehaltene Vertretungsstunden.
 * Grundlage für die Abrechnung von Mehrarbeit. Die Vertretungen werden dafür nie hart gelöscht.
 */
class AbrechnungController extends Controller
{
    public function __invoke(Request $request, Schule $schule, Benutzer $benutzer)
    {
        $request->validate(['monat' => ['required', 'date_format:Y-m']]);
        $start = Carbon::createFromFormat('Y-m-d', $request->input('monat').'-01')->startOfDay();
        $ende = $start->copy()->endOfMonth();

        $imMonat = $schule->vertretungen()->whereBetween('datum', [$start, $ende]);
        $ausfall = (clone $imMonat)->selectRaw('lehrkraft_id as id, count(*) as anzahl')->groupBy('lehrkraft_id')->pluck('anzahl', 'id');
        $zusatz = (clone $imMonat)->whereNotNull('vertretung_lehrkraft_id')
            ->selectRaw('vertretung_lehrkraft_id as id, count(*) as anzahl')->groupBy('vertretung_lehrkraft_id')->pluck('anzahl', 'id');

        $plan = $schule->aktiverStundenplan;
        $wochenstunden = $plan
            ? $plan->planstunden()->join('unterrichte', 'unterrichte.id', '=', 'planstunden.unterricht_id')
                ->selectRaw('unterrichte.lehrkraft_id as id, count(*) as anzahl')->groupBy('unterrichte.lehrkraft_id')->pluck('anzahl', 'id')
            : collect();

        return [
            'monat' => $request->input('monat'),
            // Lehrkräfte ohne Verwaltungsrolle sehen nur ihr eigenes Konto.
            'lehrkraefte' => $schule->lehrkraefte()
                ->when($benutzer->istNurLehrkraft($schule), fn ($q) => $q->whereKey($benutzer->lehrkraftIdAn($schule) ?? 0))
                ->orderBy('kuerzel')->get()->map(fn ($l) => [
                    'lehrkraft_id' => $l->id,
                    'kuerzel' => $l->kuerzel,
                    'name' => $l->name,
                    'soll_stunden_pro_woche' => $l->soll_stunden,
                    'plan_stunden_pro_woche' => (int) ($wochenstunden[$l->id] ?? 0),
                    'ausgefallen' => (int) ($ausfall[$l->id] ?? 0),
                    'zusatzstunden' => (int) ($zusatz[$l->id] ?? 0),
                    'saldo' => (int) ($zusatz[$l->id] ?? 0) - (int) ($ausfall[$l->id] ?? 0),
                ]),
        ];
    }
}
