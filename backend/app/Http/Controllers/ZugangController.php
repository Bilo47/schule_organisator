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
        $verknuepfung = [
            'lehrkraft_id' => $daten['rolle'] === 'lehrkraft' ? (int) $daten['lehrkraft_id'] : null,
            'schueler_id' => $daten['rolle'] === 'schueler' ? (int) $daten['schueler_id'] : null,
        ];
        $vorhanden = $schule->zugaenge()->where(['benutzername' => $daten['benutzername'], 'rolle' => $daten['rolle']])->first();
        if ($vorhanden && ($vorhanden->lehrkraft_id !== $verknuepfung['lehrkraft_id'] || $vorhanden->schueler_id !== $verknuepfung['schueler_id'])) {
            return response()->json(['message' => 'Dieser Benutzername hat die Rolle schon, aber mit einer anderen Verknüpfung. Bitte den alten Zugang zuerst entfernen.'], 422);
        }
        // Ein Schüler oder eine Lehrkraft hat höchstens einen Login (sonst wäre unklar, wer was gesehen hat).
        foreach (['lehrkraft_id', 'schueler_id'] as $feld) {
            if ($verknuepfung[$feld] && $schule->zugaenge()->where($feld, $verknuepfung[$feld])->where('benutzername', '!=', $daten['benutzername'])->exists()) {
                return response()->json(['message' => 'Diese Person ist schon mit einem anderen Benutzernamen verknüpft.'], 422);
            }
        }
        $zugang = $schule->zugaenge()->firstOrCreate(
            ['benutzername' => $daten['benutzername'], 'rolle' => $daten['rolle']],
            $verknuepfung,
        );

        return response()->json($zugang->load(['lehrkraft:id,kuerzel', 'schueler:id,vorname,nachname,klasse_id']), 201);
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
