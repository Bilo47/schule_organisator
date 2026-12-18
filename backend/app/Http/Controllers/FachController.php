<?php

namespace App\Http\Controllers;

use App\Models\Fach;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FachController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->faecher()->orderBy('kuerzel')->get();
    }

    public function store(Request $request, Schule $schule)
    {
        return response()->json($schule->faecher()->create($this->pruefe($request, $schule)), 201);
    }

    public function update(Request $request, Schule $schule, Fach $fach)
    {
        $fach->update($this->pruefe($request, $schule, $fach));

        return $fach;
    }

    public function destroy(Schule $schule, Fach $fach)
    {
        $fach->delete();

        return response()->noContent();
    }

    private function pruefe(Request $request, Schule $schule, ?Fach $fach = null): array
    {
        return $request->validate([
            'kuerzel' => ['required', 'string', 'max:10',
                Rule::unique('faecher')->where('schule_id', $schule->id)->ignore($fach)],
            'name' => ['required', 'string', 'max:100'],
        ]);
    }
}
