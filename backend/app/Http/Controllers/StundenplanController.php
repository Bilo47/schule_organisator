<?php

namespace App\Http\Controllers;

use App\Jobs\StundenplanBerechnen;
use App\Models\Schule;
use App\Models\Stundenplan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StundenplanController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->stundenplaene()->latest('id')->get();
    }

    /** Startet die automatische Erstellung. Die Rechnung läuft im Hintergrund, der Status kommt über show(). */
    public function store(Schule $schule)
    {
        if (! $schule->unterrichte()->exists() || ! $schule->raeume()->exists()) {
            throw ValidationException::withMessages([
                'stundentafel' => 'Bitte zuerst Räume und die Stundentafel (Unterrichte) anlegen.',
            ]);
        }
        // Pro Schule höchstens eine laufende Berechnung (#78).
        if ($schule->stundenplaene()->whereIn('status', [Stundenplan::WARTET, Stundenplan::RECHNET])->exists()) {
            throw ValidationException::withMessages(['status' => 'Für diese Schule wird gerade schon ein Plan berechnet.']);
        }
        $plan = $schule->stundenplaene()->create(['status' => Stundenplan::WARTET]);
        StundenplanBerechnen::dispatch($plan);

        return response()->json($plan->fresh(), 202);
    }

    public function show(Schule $schule, Stundenplan $stundenplan)
    {
        return $stundenplan->load([
            'planstunden.unterricht.klasse:id,name',
            'planstunden.unterricht.fach:id,kuerzel,name',
            'planstunden.unterricht.lehrkraft:id,kuerzel,vorname,nachname',
            'planstunden.raum:id,name',
        ]);
    }

    public function aktivieren(Schule $schule, Stundenplan $stundenplan)
    {
        if ($stundenplan->status !== Stundenplan::FERTIG) {
            throw ValidationException::withMessages(['status' => 'Nur fertig berechnete Pläne können aktiviert werden.']);
        }
        DB::transaction(function () use ($schule, $stundenplan) {
            $schule->stundenplaene()->update(['aktiv' => false]);
            $stundenplan->update(['aktiv' => true]);
        });

        return $stundenplan->fresh();
    }
}
