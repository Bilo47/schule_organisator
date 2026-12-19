<?php

namespace App\Http\Controllers;

use App\Models\Schule;
use App\Models\Unterricht;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Stundentafel: welche Klasse welches Fach bei wem mit wie vielen Wochenstunden hat. */
class UnterrichtController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->unterrichte()->with(['klasse:id,name', 'fach:id,kuerzel,name', 'lehrkraft:id,kuerzel'])->get();
    }

    public function store(Request $request, Schule $schule)
    {
        $unterricht = $schule->unterrichte()->create($this->pruefe($request, $schule));

        return response()->json($unterricht->load(['klasse:id,name', 'fach:id,kuerzel,name', 'lehrkraft:id,kuerzel']), 201);
    }

    public function update(Request $request, Schule $schule, Unterricht $unterricht)
    {
        $unterricht->update($this->pruefe($request, $schule));

        return $unterricht->load(['klasse:id,name', 'fach:id,kuerzel,name', 'lehrkraft:id,kuerzel']);
    }

    public function destroy(Schule $schule, Unterricht $unterricht)
    {
        $unterricht->delete();

        return response()->noContent();
    }

    private function pruefe(Request $request, Schule $schule): array
    {
        $vonSchule = fn (string $tabelle) => Rule::exists($tabelle, 'id')->where('schule_id', $schule->id);

        return $request->validate([
            'klasse_id' => ['required', $vonSchule('klassen')],
            'fach_id' => ['required', $vonSchule('faecher')],
            'lehrkraft_id' => ['required', $vonSchule('lehrkraefte')],
            'wochenstunden' => ['required', 'integer', 'between:1,40'],
        ]);
    }
}
