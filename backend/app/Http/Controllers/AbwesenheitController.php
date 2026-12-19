<?php

namespace App\Http\Controllers;

use App\Models\Abwesenheit;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AbwesenheitController extends Controller
{
    public function index(Request $request, Schule $schule)
    {
        $abfrage = $schule->abwesenheiten()->with('lehrkraft:id,kuerzel,vorname,nachname')->latest('von');
        if ($request->filled('datum')) {
            $abfrage->whereDate('von', '<=', $request->date('datum'))->whereDate('bis', '>=', $request->date('datum'));
        }

        return $abfrage->get();
    }

    public function store(Request $request, Schule $schule)
    {
        $daten = $request->validate([
            'lehrkraft_id' => ['required', Rule::exists('lehrkraefte', 'id')->where('schule_id', $schule->id)],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'grund' => ['required', Rule::in(Abwesenheit::GRUENDE)],
            'bemerkung' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($schule->abwesenheiten()->create($daten)->load('lehrkraft:id,kuerzel,vorname,nachname'), 201);
    }

    public function destroy(Schule $schule, Abwesenheit $abwesenheit)
    {
        $abwesenheit->delete();

        return response()->noContent();
    }
}
