<?php

namespace App\Http\Controllers;

use App\Models\Schule;
use App\Models\Vertretung;
use App\Notifications\VertretungMitteilung;
use App\Services\VertretungsPlaner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VertretungController extends Controller
{
    /** Vertretungsplan eines Tages: alle betroffenen Stunden mit Vertretung oder Vorschlägen. */
    public function bedarf(Request $request, Schule $schule, VertretungsPlaner $planer)
    {
        $request->validate(['datum' => ['required', 'date']]);

        return $planer->bedarf($schule, $request->date('datum'));
    }

    public function store(Request $request, Schule $schule, VertretungsPlaner $planer)
    {
        $daten = $request->validate([
            'planstunde_id' => ['required', 'integer'],
            'datum' => ['required', 'date'],
            'art' => ['required', Rule::in([Vertretung::VERTRETUNG, Vertretung::AUSFALL])],
            'vertretung_lehrkraft_id' => ['nullable', 'required_if:art,vertretung',
                Rule::exists('lehrkraefte', 'id')->where('schule_id', $schule->id)],
            'bemerkung' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = $schule->aktiverStundenplan;
        $planstunde = $plan?->planstunden()->with('unterricht.klasse')->find($daten['planstunde_id']);
        $datum = $request->date('datum');
        if (! $planstunde || $planstunde->tag !== $datum->dayOfWeekIso) {
            throw ValidationException::withMessages(['planstunde_id' => 'Diese Stunde liegt nicht im aktiven Plan an diesem Tag.']);
        }
        if ($schule->vertretungen()->where('planstunde_id', $planstunde->id)->whereDate('datum', $datum)->exists()) {
            throw ValidationException::withMessages(['planstunde_id' => 'Für diese Stunde ist bereits eine Regelung eingetragen.']);
        }
        if ($daten['art'] === Vertretung::VERTRETUNG) {
            $frei = collect($planer->vorschlaege($schule, $planstunde, $datum, limit: null))->pluck('lehrkraft_id');
            if (! $frei->contains($daten['vertretung_lehrkraft_id'])) {
                throw ValidationException::withMessages([
                    'vertretung_lehrkraft_id' => 'Diese Lehrkraft ist zu der Zeit nicht frei (abwesend, im Unterricht, gesperrt oder schon eingeteilt).',
                ]);
            }
        } else {
            $daten['vertretung_lehrkraft_id'] = null;
        }

        $vertretung = $schule->vertretungen()->create($daten + ['lehrkraft_id' => $planstunde->unterricht->lehrkraft_id]);

        $email = $planstunde->unterricht->klasse->benachrichtigung_email;
        if ($email) {
            Notification::route('mail', $email)->notify(new VertretungMitteilung($vertretung));
            $vertretung->update(['benachrichtigt_am' => now()]);
        }

        return response()->json($vertretung->load('vertretungLehrkraft:id,kuerzel,vorname,nachname'), 201);
    }

    /** Nimmt eine Regelung zurück. Der Eintrag bleibt für die Nachvollziehbarkeit gespeichert (weich gelöscht). */
    public function destroy(Schule $schule, Vertretung $vertretung)
    {
        $vertretung->delete();

        return response()->noContent();
    }
}
