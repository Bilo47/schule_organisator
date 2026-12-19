<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Klasse;
use App\Models\Note;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Noten erfassen und freigeben (#111). Lehrkräfte tragen nur in Klassen und Fächern ein, die sie unterrichten,
 * und ändern nur ihre eigenen Einträge. Schüler sehen eine Note erst nach der Freigabe.
 */
class NoteController extends Controller
{
    public function index(Request $request, Schule $schule, Klasse $klasse, Benutzer $benutzer)
    {
        $request->validate(['fach_id' => ['nullable', 'integer']]);
        // Ohne Leitungsrolle sieht eine Lehrkraft nur die Noten, die sie selbst vergeben hat.
        $nurEigene = ! $benutzer->hatRolle($schule, 'schulleitung');

        return $schule->noten()
            ->whereHas('schueler', fn ($q) => $q->where('klasse_id', $klasse->id))
            ->when($request->filled('fach_id'), fn ($q) => $q->where('fach_id', $request->integer('fach_id')))
            ->when($nurEigene, fn ($q) => $q->where('lehrkraft_id', $benutzer->lehrkraftIdAn($schule) ?? 0))
            ->with(['schueler:id,vorname,nachname', 'fach:id,kuerzel,name', 'lehrkraft:id,kuerzel'])
            ->orderByDesc('datum')->orderBy('id')
            ->get();
    }

    public function store(Request $request, Schule $schule, Klasse $klasse, Benutzer $benutzer)
    {
        $daten = $request->validate($this->regeln() + [
            'schueler_id' => ['required', Rule::exists('schueler', 'id')->where('schule_id', $schule->id)->where('klasse_id', $klasse->id)],
            'fach_id' => ['required', Rule::exists('faecher', 'id')->where('schule_id', $schule->id)],
        ]);
        $lehrkraftId = $this->unterrichtet($schule, $benutzer, $klasse->id, $daten['fach_id']);

        $note = $schule->noten()->create($this->mitFreigabe($daten, null) + ['lehrkraft_id' => $lehrkraftId]);

        return response()->json($note->load(['schueler:id,vorname,nachname', 'fach:id,kuerzel,name']), 201);
    }

    public function update(Request $request, Schule $schule, Note $note, Benutzer $benutzer)
    {
        $this->eigene($schule, $benutzer, $note);
        $daten = $request->validate(collect($this->regeln())
            ->map(fn ($r) => ['sometimes', ...array_diff($r, ['required'])])->all());
        $note->update($this->mitFreigabe($daten, $note));

        return $note->load(['schueler:id,vorname,nachname', 'fach:id,kuerzel,name']);
    }

    public function destroy(Schule $schule, Note $note, Benutzer $benutzer)
    {
        $this->eigene($schule, $benutzer, $note);
        $note->delete();

        return response()->noContent();
    }

    private function regeln(): array
    {
        return [
            'art' => ['required', Rule::in(Note::ARTEN)],
            'bezeichnung' => ['required', 'string', 'max:100', 'regex:'.Eingabe::NAME],
            'note' => ['required', 'integer', 'between:1,6'],
            'datum' => ['required', 'date_format:Y-m-d'],
            'freigegeben' => ['boolean'],
        ];
    }

    /** "freigegeben": true setzt den Zeitpunkt der Freigabe (einmalig), false nimmt sie zurück. */
    private function mitFreigabe(array $daten, ?Note $note): array
    {
        if (array_key_exists('freigegeben', $daten)) {
            $daten['freigegeben_am'] = $daten['freigegeben'] ? ($note?->freigegeben_am ?? now()) : null;
            unset($daten['freigegeben']);
        }

        return $daten;
    }

    /** Die Lehrkraft muss diese Klasse in diesem Fach laut Stundentafel unterrichten. */
    private function unterrichtet(Schule $schule, Benutzer $benutzer, int $klasseId, int $fachId): int
    {
        $lehrkraftId = $benutzer->lehrkraftIdAn($schule);
        $ok = $lehrkraftId && $schule->unterrichte()
            ->where(['lehrkraft_id' => $lehrkraftId, 'klasse_id' => $klasseId, 'fach_id' => $fachId])->exists();
        abort_unless($ok, 403, 'Noten tragen Sie nur in Klassen und Fächern ein, die Sie unterrichten.');

        return $lehrkraftId;
    }

    private function eigene(Schule $schule, Benutzer $benutzer, Note $note): void
    {
        $lehrkraftId = $benutzer->lehrkraftIdAn($schule);
        abort_unless($lehrkraftId && $note->lehrkraft_id === $lehrkraftId, 403, 'Sie können nur Noten ändern, die Sie selbst vergeben haben.');
    }
}
