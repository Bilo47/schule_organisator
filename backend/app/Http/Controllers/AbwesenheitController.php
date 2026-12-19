<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Abwesenheit;
use App\Models\Schule;
use App\Services\Benachrichtiger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Abwesenheiten von Lehrkräften. Gespeichert wird nur der Zeitraum, nie ein Grund
 * (Entscheidung 19.12.2026: keine Gesundheitsdaten).
 */
class AbwesenheitController extends Controller
{
    public function index(Request $request, Schule $schule)
    {
        $request->validate(['datum' => ['nullable', 'date_format:Y-m-d']]);
        $abfrage = $schule->abwesenheiten()->with('lehrkraft:id,kuerzel,vorname,nachname')->latest('von');
        if ($request->filled('datum')) {
            $abfrage->whereDate('von', '<=', $request->date('datum'))->whereDate('bis', '>=', $request->date('datum'));
        }

        return $abfrage->get();
    }

    public function store(Request $request, Schule $schule, Benutzer $benutzer, Benachrichtiger $benachrichtiger)
    {
        $daten = $request->validate([
            'lehrkraft_id' => ['required', Rule::exists('lehrkraefte', 'id')->where('schule_id', $schule->id)],
            'von' => ['required', 'date_format:Y-m-d'],
            'bis' => ['required', 'date_format:Y-m-d', 'after_or_equal:von'],
        ]);
        // Lehrkräfte ohne Verwaltungsrolle melden nur sich selbst ab.
        if ($benutzer->istNurLehrkraft($schule) && (int) $daten['lehrkraft_id'] !== $benutzer->lehrkraftIdAn($schule)) {
            return response()->json(['message' => 'Du kannst nur deine eigene Abwesenheit melden.'], 403);
        }

        $abwesenheit = $schule->abwesenheiten()->create($daten)->load('lehrkraft:id,kuerzel,vorname,nachname');

        // Stundenplaner erfahren sofort davon, damit sie Vertretungen regeln. Nie mit Grund.
        $zeitraum = $abwesenheit->von->equalTo($abwesenheit->bis)
            ? 'am '.$abwesenheit->von->format('d.m.')
            : 'vom '.$abwesenheit->von->format('d.m.').' bis '.$abwesenheit->bis->format('d.m.');
        $benachrichtiger->anRollen($schule, ['stundenplaner'], 'abwesenheit_neu',
            $abwesenheit->lehrkraft->name.' ist '.$zeitraum.' abwesend', 'Vertretungen prüfen.', 'vertretung', ausser: $benutzer->benutzername);

        return response()->json($abwesenheit, 201);
    }

    public function destroy(Schule $schule, Abwesenheit $abwesenheit, Benutzer $benutzer)
    {
        if ($benutzer->istNurLehrkraft($schule) && $abwesenheit->lehrkraft_id !== $benutzer->lehrkraftIdAn($schule)) {
            return response()->json(['message' => 'Du kannst nur deine eigene Abwesenheit löschen.'], 403);
        }
        $abwesenheit->delete();

        return response()->noContent();
    }
}
