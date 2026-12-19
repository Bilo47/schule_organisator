<?php

namespace App\Http\Controllers;

use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchuleController extends Controller
{
    public function index()
    {
        return Schule::orderBy('name')->get();
    }

    public function store(Request $request)
    {
        return response()->json(Schule::create($this->pruefe($request)), 201);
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
            'name' => ['required', 'string', 'max:200'],
            'schulnummer' => ['nullable', 'string', 'max:20', Rule::unique('schulen')->ignore($schule)],
            'tage_pro_woche' => ['integer', 'between:1,6'],
            'stunden_pro_tag' => ['integer', 'between:1,12'],
        ]);
    }
}
