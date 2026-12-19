<?php

namespace App\Http\Controllers;

use App\Models\Raum;
use App\Models\Raumart;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RaumController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->raeume()->orderBy('name')->get();
    }

    public function store(Request $request, Schule $schule)
    {
        return response()->json($schule->raeume()->create($this->pruefe($request, $schule)), 201);
    }

    public function update(Request $request, Schule $schule, Raum $raum)
    {
        $raum->update($this->pruefe($request, $schule, $raum));

        return $raum;
    }

    public function destroy(Schule $schule, Raum $raum)
    {
        $plan = $schule->aktiverStundenplan;
        if ($plan && $plan->planstunden()->where('raum_id', $raum->id)->exists()) {
            return response()->json(['message' => 'Der Raum wird im aktiven Stundenplan genutzt. Bitte erst einen neuen Plan ohne ihn erstellen.'], 422);
        }
        $raum->delete();

        return response()->noContent();
    }

    private function pruefe(Request $request, Schule $schule, ?Raum $raum = null): array
    {
        return $request->validate([
            'raumart' => ['sometimes', Rule::in(Raumart::ALLE)],
            'name' => ['required', 'string', 'max:50', 'regex:'.Eingabe::NAME,
                Rule::unique('raeume')->where('schule_id', $schule->id)->ignore($raum)],
        ]);
    }
}
