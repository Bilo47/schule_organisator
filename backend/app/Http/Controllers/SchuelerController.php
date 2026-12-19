<?php

namespace App\Http\Controllers;

use App\Models\Schueler;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Schülerinnen und Schüler einer Schule (Stammdaten, gepflegt von Schuladmin und Sekretariat). */
class SchuelerController extends Controller
{
    public function index(Request $request, Schule $schule)
    {
        $request->validate(['klasse_id' => ['nullable', 'integer']]);

        return $schule->schueler()
            ->when($request->filled('klasse_id'), fn ($q) => $q->where('klasse_id', $request->integer('klasse_id')))
            ->with('klasse:id,name')
            ->orderBy('nachname')->orderBy('vorname')
            ->get();
    }

    public function store(Request $request, Schule $schule)
    {
        return response()->json($schule->schueler()->create($this->pruefe($request, $schule))->load('klasse:id,name'), 201);
    }

    public function update(Request $request, Schule $schule, Schueler $schueler)
    {
        $schueler->update($this->pruefe($request, $schule, $schueler));

        return $schueler->load('klasse:id,name');
    }

    public function destroy(Schule $schule, Schueler $schueler)
    {
        // Noten und Fehlzeiten unterliegen Aufbewahrungsfristen: dann nicht einfach löschen (Abgang später über #105).
        if ($schueler->noten()->exists() || $schueler->fehlzeiten()->exists()) {
            return response()->json(['message' => 'Zu diesem Schüler gibt es Noten oder Fehlzeiten. Er kann deshalb nicht gelöscht werden.'], 422);
        }
        $schueler->delete();

        return response()->noContent();
    }

    private function pruefe(Request $request, Schule $schule, ?Schueler $schueler = null): array
    {
        return $request->validate([
            'klasse_id' => ['required', Rule::exists('klassen', 'id')->where('schule_id', $schule->id)],
            'vorname' => ['required', 'string', 'max:100', 'regex:'.Eingabe::NAME],
            'nachname' => ['required', 'string', 'max:100', 'regex:'.Eingabe::NAME],
            'kennung' => ['nullable', 'string', 'max:50', 'alpha_dash',
                Rule::unique('schueler')->where('schule_id', $schule->id)->ignore($schueler)],
        ]);
    }
}
