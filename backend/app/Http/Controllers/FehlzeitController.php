<?php

namespace App\Http\Controllers;

use App\Models\Fehlzeit;
use App\Models\Klasse;
use App\Models\Schule;
use Illuminate\Http\Request;

/** Fehlzeiten einer Klasse ansehen und als entschuldigt markieren. Erfasst werden sie im Klassenbuch. */
class FehlzeitController extends Controller
{
    public function index(Request $request, Schule $schule, Klasse $klasse)
    {
        $request->validate(['von' => ['nullable', 'date_format:Y-m-d'], 'bis' => ['nullable', 'date_format:Y-m-d']]);

        return $schule->fehlzeiten()
            ->whereHas('schueler', fn ($q) => $q->where('klasse_id', $klasse->id))
            ->when($request->filled('von'), fn ($q) => $q->whereDate('datum', '>=', $request->date('von')))
            ->when($request->filled('bis'), fn ($q) => $q->whereDate('datum', '<=', $request->date('bis')))
            ->with('schueler:id,vorname,nachname')
            ->orderByDesc('datum')->orderBy('stunde')
            ->get();
    }

    public function update(Request $request, Schule $schule, Fehlzeit $fehlzeit)
    {
        $fehlzeit->update($request->validate(['entschuldigt' => ['required', 'boolean']]));

        return $fehlzeit->load('schueler:id,vorname,nachname');
    }
}
