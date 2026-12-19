<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Klasse;
use App\Models\Schule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Digitales Klassenbuch: Thema, Hausaufgaben und fehlende Schüler pro Stunde (ohne Grund, #121). */
class KlassenbuchController extends Controller
{
    public function index(Request $request, Schule $schule, Klasse $klasse)
    {
        $request->validate(['von' => ['nullable', 'date_format:Y-m-d'], 'bis' => ['nullable', 'date_format:Y-m-d']]);

        return $schule->klassenbuchEintraege()
            ->where('klasse_id', $klasse->id)
            ->when($request->filled('von'), fn ($q) => $q->whereDate('datum', '>=', $request->date('von')))
            ->when($request->filled('bis'), fn ($q) => $q->whereDate('datum', '<=', $request->date('bis')))
            ->with(['fach:id,kuerzel', 'lehrkraft:id,kuerzel', 'fehlzeiten.schueler:id,vorname,nachname'])
            ->orderByDesc('datum')->orderBy('stunde')
            ->get();
    }

    /** Legt einen Eintrag an oder überschreibt den Eintrag derselben Stunde. */
    public function store(Request $request, Schule $schule, Klasse $klasse, Benutzer $benutzer)
    {
        $vonSchule = fn (string $tabelle) => Rule::exists($tabelle, 'id')->where('schule_id', $schule->id);
        $daten = $request->validate([
            'datum' => ['required', 'date_format:Y-m-d'],
            'stunde' => ['required', 'integer', 'between:1,'.$schule->stunden_pro_tag],
            'fach_id' => ['nullable', $vonSchule('faecher')],
            'thema' => ['required', 'string', 'max:255'],
            'hausaufgaben' => ['nullable', 'string', 'max:2000'],
            // Fehlende Schüler als Auswahl aus der Klasse, kein Freitext mehr (#121).
            'fehlende_schueler' => ['sometimes', 'array'],
            'fehlende_schueler.*' => ['integer', 'distinct',
                Rule::exists('schueler', 'id')->where('schule_id', $schule->id)->where('klasse_id', $klasse->id)],
        ]);
        $fehlende = $daten['fehlende_schueler'] ?? null;
        unset($daten['fehlende_schueler']);

        // Eingetragen wird immer im Namen der angemeldeten Lehrkraft.
        $daten['lehrkraft_id'] = $benutzer->lehrkraftIdAn($schule);
        $schluessel = ['klasse_id' => $klasse->id, 'stunde' => $daten['stunde']];
        $finde = fn () => $schule->klassenbuchEintraege()->where($schluessel)->whereDate('datum', $daten['datum'])->first();

        $eintrag = $finde();
        if (! $eintrag) {
            try {
                $eintrag = $schule->klassenbuchEintraege()->create($daten + ['klasse_id' => $klasse->id]);
            } catch (UniqueConstraintViolationException) {
                // Gleichzeitig angelegt (#76): dann den vorhandenen Eintrag aktualisieren.
                $eintrag = $finde();
            }
        }
        DB::transaction(function () use ($eintrag, $daten, $fehlende, $schule) {
            $eintrag->update($daten);
            if ($fehlende !== null) {
                // Abgleich: wer nicht mehr fehlt, wird entfernt; wer schon eingetragen ist, behält "entschuldigt".
                $eintrag->fehlzeiten()->whereNotIn('schueler_id', $fehlende)->delete();
                foreach ($fehlende as $schuelerId) {
                    $eintrag->fehlzeiten()->firstOrCreate(['schueler_id' => $schuelerId],
                        ['schule_id' => $schule->id, 'datum' => $eintrag->datum, 'stunde' => $eintrag->stunde]);
                }
            }
        });

        return response()->json($eintrag->load(['fach:id,kuerzel', 'lehrkraft:id,kuerzel', 'fehlzeiten.schueler:id,vorname,nachname']), 201);
    }
}
