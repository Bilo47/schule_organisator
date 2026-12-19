<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;
use App\Models\Benachrichtigung;
use App\Models\Schule;
use Illuminate\Http\Request;

/** Glocke oben rechts: jede Person sieht nur ihre eigenen Benachrichtigungen an dieser Schule. */
class BenachrichtigungController extends Controller
{
    private function eigene(Schule $schule, Benutzer $benutzer)
    {
        return Benachrichtigung::where('schule_id', $schule->id)->where('benutzername', $benutzer->benutzername);
    }

    public function index(Schule $schule, Benutzer $benutzer)
    {
        return [
            'ungelesen' => $this->eigene($schule, $benutzer)->whereNull('gelesen_am')->count(),
            'eintraege' => $this->eigene($schule, $benutzer)->latest()->latest('id')->limit(30)->get(),
        ];
    }

    /** Markiert die genannten oder, ohne ids, alle eigenen Benachrichtigungen als gelesen. */
    public function gelesen(Request $request, Schule $schule, Benutzer $benutzer)
    {
        $daten = $request->validate(['ids' => ['nullable', 'array', 'max:100'], 'ids.*' => ['integer']]);

        $this->eigene($schule, $benutzer)->whereNull('gelesen_am')
            ->when(! empty($daten['ids']), fn ($q) => $q->whereIn('id', $daten['ids']))
            ->update(['gelesen_am' => now()]);

        return response()->noContent();
    }
}
