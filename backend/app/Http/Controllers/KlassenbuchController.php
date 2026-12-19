<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Klasse;
use App\Models\Schule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Digitales Klassenbuch: Thema, Hausaufgaben und Fehlende pro Stunde. */
class KlassenbuchController extends Controller
{
    public function index(Request $request, Schule $schule, Klasse $klasse)
    {
        $request->validate(['von' => ['nullable', 'date_format:Y-m-d'], 'bis' => ['nullable', 'date_format:Y-m-d']]);

        return $schule->klassenbuchEintraege()
            ->where('klasse_id', $klasse->id)
            ->when($request->filled('von'), fn ($q) => $q->whereDate('datum', '>=', $request->date('von')))
            ->when($request->filled('bis'), fn ($q) => $q->whereDate('datum', '<=', $request->date('bis')))
            ->with(['fach:id,kuerzel', 'lehrkraft:id,kuerzel'])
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
            'fehlende' => ['nullable', 'string', 'max:2000'],
        ]);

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
        $eintrag->update($daten);

        return response()->json($eintrag->load(['fach:id,kuerzel', 'lehrkraft:id,kuerzel']), 201);
    }
}
