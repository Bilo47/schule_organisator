<?php

namespace App\Http\Controllers;

use App\Models\Klasse;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KlasseController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->klassen()->orderBy('name')->get();
    }

    public function store(Request $request, Schule $schule)
    {
        return response()->json($schule->klassen()->create($this->pruefe($request, $schule)), 201);
    }

    public function update(Request $request, Schule $schule, Klasse $klasse)
    {
        $klasse->update($this->pruefe($request, $schule, $klasse));

        return $klasse;
    }

    public function destroy(Schule $schule, Klasse $klasse)
    {
        $anzahl = $schule->unterrichte()->where('klasse_id', $klasse->id)->count();
        if ($anzahl > 0) {
            return response()->json(['message' => "Die Klasse hat noch $anzahl Unterrichte in der Stundentafel. Bitte diese zuerst entfernen."], 422);
        }
        $klasse->delete();

        return response()->noContent();
    }

    private function pruefe(Request $request, Schule $schule, ?Klasse $klasse = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:'.Eingabe::NAME,
                Rule::unique('klassen')->where('schule_id', $schule->id)->ignore($klasse)],
            'benachrichtigung_email' => ['nullable', 'email'],
        ]);
    }
}
