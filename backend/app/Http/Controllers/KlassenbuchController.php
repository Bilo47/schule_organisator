<?php

namespace App\Http\Controllers;

use App\Models\Klasse;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Digitales Klassenbuch: Thema, Hausaufgaben und Fehlende pro Stunde. */
class KlassenbuchController extends Controller
{
    public function index(Request $request, Schule $schule, Klasse $klasse)
    {
        $request->validate(['von' => ['nullable', 'date'], 'bis' => ['nullable', 'date']]);

        return $schule->klassenbuchEintraege()
            ->where('klasse_id', $klasse->id)
            ->when($request->filled('von'), fn ($q) => $q->whereDate('datum', '>=', $request->date('von')))
            ->when($request->filled('bis'), fn ($q) => $q->whereDate('datum', '<=', $request->date('bis')))
            ->with(['fach:id,kuerzel', 'lehrkraft:id,kuerzel'])
            ->orderByDesc('datum')->orderBy('stunde')
            ->get();
    }

    /** Legt einen Eintrag an oder überschreibt den Eintrag derselben Stunde. */
    public function store(Request $request, Schule $schule, Klasse $klasse)
    {
        $vonSchule = fn (string $tabelle) => Rule::exists($tabelle, 'id')->where('schule_id', $schule->id);
        $daten = $request->validate([
            'datum' => ['required', 'date'],
            'stunde' => ['required', 'integer', 'between:1,'.$schule->stunden_pro_tag],
            'fach_id' => ['nullable', $vonSchule('faecher')],
            'lehrkraft_id' => ['nullable', $vonSchule('lehrkraefte')],
            'thema' => ['required', 'string', 'max:255'],
            'hausaufgaben' => ['nullable', 'string', 'max:2000'],
            'fehlende' => ['nullable', 'string', 'max:2000'],
        ]);

        $eintrag = $schule->klassenbuchEintraege()
            ->where('klasse_id', $klasse->id)->whereDate('datum', $daten['datum'])->where('stunde', $daten['stunde'])
            ->first();
        $eintrag
            ? $eintrag->update($daten)
            : $eintrag = $schule->klassenbuchEintraege()->create($daten + ['klasse_id' => $klasse->id]);

        return response()->json($eintrag->load(['fach:id,kuerzel', 'lehrkraft:id,kuerzel']), 201);
    }
}
