<?php

namespace App\Http\Controllers;

use App\Models\Schule;
use App\Models\Zugang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Konten und Rollen einer Schule vergeben (Schuladmin). */
class ZugangController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->zugaenge()->with(['lehrkraft:id,kuerzel', 'schueler:id,vorname,nachname,klasse_id'])->orderBy('benutzername')->get();
    }

    public function store(Request $request, Schule $schule)
    {
        $daten = $request->validate([
            'benutzername' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._@-]+$/'],
            'rolle' => ['required', Rule::in(config('rechte.rollen'))],
            'lehrkraft_id' => ['nullable', 'required_if:rolle,lehrkraft', Rule::exists('lehrkraefte', 'id')->where('schule_id', $schule->id)],
            'schueler_id' => ['nullable', 'required_if:rolle,schueler', Rule::exists('schueler', 'id')->where('schule_id', $schule->id)],
        ]);
        $zugang = $schule->zugaenge()->firstOrCreate(
            ['benutzername' => $daten['benutzername'], 'rolle' => $daten['rolle']],
            [
                'lehrkraft_id' => $daten['rolle'] === 'lehrkraft' ? $daten['lehrkraft_id'] : null,
                'schueler_id' => $daten['rolle'] === 'schueler' ? $daten['schueler_id'] : null,
            ],
        );

        return response()->json($zugang, 201);
    }

    public function destroy(Schule $schule, Zugang $zugang)
    {
        if ($zugang->rolle === 'schuladmin' && $schule->zugaenge()->where('rolle', 'schuladmin')->count() === 1) {
            return response()->json(['message' => 'Der letzte Schuladmin kann nicht entfernt werden.'], 422);
        }
        $zugang->delete();

        return response()->noContent();
    }
}
