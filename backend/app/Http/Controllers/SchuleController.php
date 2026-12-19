<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SchuleController extends Controller
{
    /** Nur die Schulen, an denen die Person einen Zugang hat. Betreiber sehen alle Namen. */
    public function index(Benutzer $benutzer)
    {
        return Schule::query()
            ->unless($benutzer->istBetreiber(), fn ($q) => $q->whereIn('id', $benutzer->schulIds()))
            ->orderBy('name')
            ->get();
    }

    /** Neue Schule mit erstem Schuladmin. Nur für Betreiber. */
    public function store(Request $request, Benutzer $benutzer)
    {
        abort_unless($benutzer->istBetreiber(), 403, 'Schulen legt nur der Betreiber an.');
        $daten = $this->pruefe($request) + $request->validate([
            'schuladmin_benutzername' => ['required', 'string', 'max:100'],
        ]);

        $schule = DB::transaction(function () use ($daten) {
            $schule = Schule::create($daten);
            $schule->zugaenge()->create(['benutzername' => $daten['schuladmin_benutzername'], 'rolle' => 'schuladmin']);

            return $schule;
        });

        return response()->json($schule, 201);
    }

    public function show(Schule $schule)
    {
        return $schule;
    }

    public function update(Request $request, Schule $schule)
    {
        $schule->update($this->pruefe($request, $schule));

        return $schule;
    }

    private function pruefe(Request $request, ?Schule $schule = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200', 'regex:'.Eingabe::NAME],
            'schulnummer' => ['nullable', 'string', 'max:20', 'alpha_dash', Rule::unique('schulen')->ignore($schule)],
            'tage_pro_woche' => ['integer', 'between:1,6'],
            'stunden_pro_tag' => ['integer', 'between:1,12'],
        ]);
    }
}
