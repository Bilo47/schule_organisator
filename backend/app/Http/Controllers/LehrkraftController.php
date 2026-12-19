<?php

namespace App\Http\Controllers;

use App\Models\Lehrkraft;
use App\Models\Schule;
use App\Models\Vertretung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LehrkraftController extends Controller
{
    public function index(Schule $schule)
    {
        return $schule->lehrkraefte()->with(['faecher:id,kuerzel', 'sperrzeiten'])->orderBy('kuerzel')->get();
    }

    public function store(Request $request, Schule $schule)
    {
        $lehrkraft = DB::transaction(function () use ($request, $schule) {
            $daten = $this->pruefe($request, $schule);
            $lehrkraft = $schule->lehrkraefte()->create($daten);
            $this->speichereFaecherUndSperrzeiten($lehrkraft, $daten);

            return $lehrkraft;
        });

        return response()->json($lehrkraft->load(['faecher:id,kuerzel', 'sperrzeiten']), 201);
    }

    public function update(Request $request, Schule $schule, Lehrkraft $lehrkraft)
    {
        DB::transaction(function () use ($request, $schule, $lehrkraft) {
            $daten = $this->pruefe($request, $schule, $lehrkraft);
            $lehrkraft->update($daten);
            $this->speichereFaecherUndSperrzeiten($lehrkraft, $daten);
        });

        return $lehrkraft->load(['faecher:id,kuerzel', 'sperrzeiten']);
    }

    public function destroy(Schule $schule, Lehrkraft $lehrkraft)
    {
        $unterrichte = $schule->unterrichte()->where('lehrkraft_id', $lehrkraft->id)->count();
        $vertretungen = Vertretung::withTrashed()->where('schule_id', $schule->id)
            ->where(fn ($q) => $q->where('lehrkraft_id', $lehrkraft->id)->orWhere('vertretung_lehrkraft_id', $lehrkraft->id))
            ->count();
        if ($unterrichte > 0 || $vertretungen > 0) {
            return response()->json(['message' => "Die Lehrkraft hat noch $unterrichte Unterrichte und $vertretungen Vertretungen in der Abrechnung. "
                .'Sie kann deshalb nicht gelöscht werden.'], 422);
        }
        $lehrkraft->delete();

        return response()->noContent();
    }

    private function speichereFaecherUndSperrzeiten(Lehrkraft $lehrkraft, array $daten): void
    {
        if (array_key_exists('fach_ids', $daten)) {
            $lehrkraft->faecher()->sync($daten['fach_ids']);
        }
        if (array_key_exists('sperrzeiten', $daten)) {
            $lehrkraft->sperrzeiten()->delete();
            $lehrkraft->sperrzeiten()->createMany(collect($daten['sperrzeiten'])->unique(fn ($s) => "{$s['tag']}-{$s['stunde']}"));
        }
    }

    private function pruefe(Request $request, Schule $schule, ?Lehrkraft $lehrkraft = null): array
    {
        return $request->validate([
            'kuerzel' => ['required', 'string', 'max:10', 'alpha_dash:ascii',
                Rule::unique('lehrkraefte')->where('schule_id', $schule->id)->ignore($lehrkraft)],
            'vorname' => ['required', 'string', 'max:100', 'regex:'.Eingabe::NAME],
            'nachname' => ['required', 'string', 'max:100', 'regex:'.Eingabe::NAME],
            'email' => ['nullable', 'email'],
            'soll_stunden' => ['numeric', 'between:0,40'],
            'fach_ids' => ['array'],
            'fach_ids.*' => [Rule::exists('faecher', 'id')->where('schule_id', $schule->id)],
            'sperrzeiten' => ['array'],
            'sperrzeiten.*.tag' => ['required', 'integer', 'between:1,'.$schule->tage_pro_woche],
            'sperrzeiten.*.stunde' => ['required', 'integer', 'between:1,'.$schule->stunden_pro_tag],
        ]);
    }
}
