<?php

namespace App\Http\Controllers;

use App\Models\Schueler;
use App\Models\Schule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Schülerliste als CSV einlesen (z. B. Export aus der Schulverwaltung), Vorstufe zum Untis-/DaNiS-Import (#105).
 *
 * Kopfzeile mit den Spalten Nachname, Vorname, Klasse und optional Kennung und Benutzername
 * (Trennzeichen Semikolon, Komma oder Tab). Mit Kennung werden vorhandene Schüler aktualisiert,
 * ohne Kennung werden gleiche Namen in derselben Klasse übersprungen. Mit Benutzername wird gleich
 * der Login für die Schüler-App verknüpft. Fehler werden pro Zeile gemeldet; dann wird nichts gespeichert.
 * Mit "probelauf": true wird nur geprüft und angezeigt, was passieren würde.
 */
class SchuelerImportController extends Controller
{
    private const MAX_ZEILEN = 3000;

    public function __invoke(Request $request, Schule $schule)
    {
        $request->validate([
            'csv' => ['required', 'string', 'max:1000000'],
            'probelauf' => ['boolean'],
        ]);
        $probelauf = $request->boolean('probelauf');

        [$zeilen, $fehler] = $this->lesen($request->string('csv')->toString());
        if (! $fehler) {
            [$plan, $fehler] = $this->planen($schule, $zeilen);
        }
        if ($fehler) {
            return response()->json([
                'message' => 'Die Datei enthält Fehler. Es wurde nichts gespeichert.',
                'errors' => collect($fehler)->mapWithKeys(fn ($text, $i) => ["zeile_$i" => [$text]]),
            ], 422);
        }

        if (! $probelauf) {
            DB::transaction(fn () => $this->ausfuehren($schule, $plan));
        }

        $anzahl = fn (string $aktion) => collect($plan)->where('aktion', $aktion)->count();

        return [
            'probelauf' => $probelauf,
            'neu' => $anzahl('neu'),
            'aktualisiert' => $anzahl('aktualisiert'),
            'unveraendert' => $anzahl('unveraendert'),
            'logins' => collect($plan)->whereNotNull('benutzername')->where('login_neu', true)->count(),
            'zeilen' => collect($plan)->map(fn ($p) => [
                'zeile' => $p['zeile'],
                'nachname' => $p['daten']['nachname'],
                'vorname' => $p['daten']['vorname'],
                'klasse' => $p['klasse_name'],
                'aktion' => $p['aktion'],
                'benutzername' => $p['benutzername'],
            ])->values(),
        ];
    }

    /** @return array{0: array<int,array<string,string>>, 1: array<int,string>} Zeilen (Nummer => Spalten) und Fehler */
    private function lesen(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv); // BOM aus Excel
        $roh = preg_split('/\r\n|\n|\r/', trim($csv));
        $kopf = $roh[0] ?? '';
        $trenner = collect([';', "\t", ','])->sortByDesc(fn ($t) => substr_count($kopf, $t))->first();
        $spalten = array_map(fn ($s) => Str::of($s)->trim()->lower()->replace(['ü', 'ä'], ['ue', 'ae'])->toString(), str_getcsv($kopf, $trenner, '"', ''));

        $fehlend = array_diff(['nachname', 'vorname', 'klasse'], $spalten);
        if ($fehlend) {
            return [[], [1 => 'Zeile 1: Die Kopfzeile braucht die Spalten Nachname, Vorname und Klasse (optional Kennung und Benutzername). Es fehlt: '.implode(', ', $fehlend).'.']];
        }
        if (count($roh) - 1 > self::MAX_ZEILEN) {
            return [[], [1 => 'Höchstens '.self::MAX_ZEILEN.' Schüler pro Datei.']];
        }

        $zeilen = [];
        foreach (array_slice($roh, 1, null, true) as $i => $text) {
            if (trim($text) === '') {
                continue;
            }
            $werte = array_map('trim', str_getcsv($text, $trenner, '"', ''));
            $zeilen[$i + 1] = array_combine($spalten, array_pad(array_slice($werte, 0, count($spalten)), count($spalten), ''));
        }
        if (! $zeilen) {
            return [[], [2 => 'Die Datei enthält keine Schüler.']];
        }

        return [$zeilen, []];
    }

    /** Prüft jede Zeile und legt fest, was mit ihr passiert. */
    private function planen(Schule $schule, array $zeilen): array
    {
        $klassen = $schule->klassen()->get()->keyBy(fn ($k) => mb_strtolower($k->name));
        $vorhanden = $schule->schueler()->get();
        $nachKennung = $vorhanden->whereNotNull('kennung')->keyBy('kennung');
        $logins = $schule->zugaenge()->where('rolle', 'schueler')->get()->keyBy('benutzername');
        $plan = [];
        $fehler = [];
        $gesehen = ['kennung' => [], 'benutzername' => []];

        foreach ($zeilen as $nr => $z) {
            $meldungen = [];
            foreach (['nachname', 'vorname'] as $feld) {
                if ($z[$feld] === '' || mb_strlen($z[$feld]) > 100 || ! preg_match(Eingabe::NAME, $z[$feld])) {
                    $meldungen[] = ucfirst($feld).' fehlt oder enthält unerlaubte Zeichen';
                }
            }
            $klasse = $klassen->get(mb_strtolower($z['klasse']));
            if (! $klasse) {
                $meldungen[] = $z['klasse'] === '' ? 'Klasse fehlt' : "Klasse „{$z['klasse']}“ gibt es nicht (bitte zuerst unter Stammdaten anlegen)";
            }
            $kennung = ($z['kennung'] ?? '') ?: null;
            if ($kennung !== null && (mb_strlen($kennung) > 50 || ! preg_match('/^[\w-]+$/u', $kennung))) {
                $meldungen[] = 'Kennung enthält unerlaubte Zeichen';
            } elseif ($kennung !== null && isset($gesehen['kennung'][$kennung])) {
                $meldungen[] = "Kennung {$kennung} kommt doppelt vor (auch in Zeile {$gesehen['kennung'][$kennung]})";
            }
            $benutzername = ($z['benutzername'] ?? '') ?: null;
            if ($benutzername !== null && (mb_strlen($benutzername) > 100 || ! preg_match('/^[A-Za-z0-9._@-]+$/', $benutzername))) {
                $meldungen[] = 'Benutzername enthält unerlaubte Zeichen';
            } elseif ($benutzername !== null && isset($gesehen['benutzername'][$benutzername])) {
                $meldungen[] = "Benutzername {$benutzername} kommt doppelt vor (auch in Zeile {$gesehen['benutzername'][$benutzername]})";
            }
            if ($kennung) {
                $gesehen['kennung'][$kennung] = $nr;
            }
            if ($benutzername) {
                $gesehen['benutzername'][$benutzername] = $nr;
            }
            if ($meldungen) {
                $fehler[$nr] = "Zeile $nr: ".implode('; ', $meldungen).'.';

                continue;
            }

            $daten = ['vorname' => $z['vorname'], 'nachname' => $z['nachname'], 'klasse_id' => $klasse->id, 'kennung' => $kennung];
            $bestehend = $kennung ? $nachKennung->get($kennung)
                : $vorhanden->first(fn (Schueler $s) => $s->kennung === null && $s->klasse_id === $klasse->id
                    && mb_strtolower($s->vorname) === mb_strtolower($z['vorname']) && mb_strtolower($s->nachname) === mb_strtolower($z['nachname']));
            $aktion = ! $bestehend ? 'neu'
                : (($bestehend->vorname === $daten['vorname'] && $bestehend->nachname === $daten['nachname'] && $bestehend->klasse_id === $daten['klasse_id']) ? 'unveraendert' : 'aktualisiert');

            // Ein Benutzername darf nicht schon zu einem anderen Schüler gehören.
            $login = $benutzername ? $logins->get($benutzername) : null;
            if ($login && (! $bestehend || $login->schueler_id !== $bestehend->id)) {
                $fehler[$nr] = "Zeile $nr: Benutzername {$benutzername} ist schon mit einem anderen Schüler verknüpft.";

                continue;
            }

            $plan[] = ['zeile' => $nr, 'daten' => $daten, 'klasse_name' => $klasse->name, 'bestehend' => $bestehend,
                'aktion' => $aktion, 'benutzername' => $benutzername, 'login_neu' => $benutzername !== null && ! $login];
        }

        return [$plan, $fehler];
    }

    private function ausfuehren(Schule $schule, array $plan): void
    {
        foreach ($plan as $p) {
            $schueler = $p['bestehend'];
            if (! $schueler) {
                $schueler = $schule->schueler()->create($p['daten']);
            } elseif ($p['aktion'] === 'aktualisiert') {
                $schueler->update($p['daten']);
            }
            if ($p['login_neu']) {
                $schule->zugaenge()->create(['benutzername' => $p['benutzername'], 'rolle' => 'schueler', 'schueler_id' => $schueler->id]);
            }
        }
    }
}
