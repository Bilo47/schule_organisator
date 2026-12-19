<?php

namespace Database\Seeders;

use App\Models\Schule;
use Illuminate\Database\Seeder;

/**
 * Erfundene Demo-Schule mit 6 Klassen, 24 Schülern, 14 Lehrkräften und 168 Wochenstunden.
 * Alle Namen sind ausgedacht. Aufruf: php artisan db:seed
 */
class DemoSchuleSeeder extends Seeder
{
    public function run(): void
    {
        $schule = Schule::create(['name' => 'Demo-Berufsschule Musterstadt', 'schulnummer' => 'DEMO-001',
            'tage_pro_woche' => 5, 'stunden_pro_tag' => 8]);

        $faecher = collect([
            ['DE', 'Deutsch'], ['EN', 'Englisch'], ['MA', 'Mathematik'], ['PO', 'Politik'],
            ['SP', 'Sport'], ['RE', 'Religion'], ['IT', 'IT-Systeme'], ['AE', 'Anwendungsentwicklung'],
            ['WI', 'Wirtschaft'], ['NW', 'Netzwerktechnik'],
        ])->mapWithKeys(fn ($f) => [$f[0] => $schule->faecher()->create(['kuerzel' => $f[0], 'name' => $f[1],
            'raumart' => match ($f[0]) {
                'SP' => 'sporthalle',
                'IT', 'AE', 'NW' => 'edv',
                default => 'normal',
            }])]);

        foreach (['A101', 'A102', 'A103', 'A104', 'B201', 'B202'] as $raum) {
            $schule->raeume()->create(['name' => $raum, 'raumart' => 'normal']);
        }
        foreach (['EDV1', 'EDV2', 'EDV3'] as $raum) {
            $schule->raeume()->create(['name' => $raum, 'raumart' => 'edv']);
        }
        $schule->raeume()->create(['name' => 'Halle', 'raumart' => 'sporthalle']);

        // Kürzel, Vorname, Nachname, Sollstunden, Fächer, Sperrzeiten [Tag, Stunde]
        $lehrkraefte = collect([
            ['MUE', 'Anna', 'Müller', 25.5, ['DE', 'PO'], []],
            ['SCH', 'Jonas', 'Schmidt', 25.5, ['EN', 'DE'], [[1, 1], [1, 2]]],
            ['WEB', 'Clara', 'Weber', 25.5, ['MA', 'NW'], []],
            ['FIS', 'Paul', 'Fischer', 25.5, ['SP', 'PO'], [[5, 7], [5, 8]]],
            ['WAG', 'Lea', 'Wagner', 12.0, ['RE', 'DE'], [[3, 1], [3, 2], [3, 3], [3, 4], [3, 5], [3, 6], [3, 7], [3, 8]]],
            ['BEC', 'Tim', 'Becker', 25.5, ['IT', 'NW'], []],
            ['HOF', 'Mia', 'Hoffmann', 25.5, ['AE', 'IT'], []],
            ['KOC', 'Ben', 'Koch', 25.5, ['WI', 'PO'], []],
            ['RIC', 'Lina', 'Richter', 20.0, ['EN', 'WI'], [[2, 7], [2, 8]]],
            ['KLE', 'Noah', 'Klein', 25.5, ['AE', 'MA'], []],
            ['WOL', 'Emma', 'Wolf', 25.5, ['IT', 'AE'], []],
            ['SCR', 'Finn', 'Schröder', 25.5, ['NW', 'IT'], []],
            ['NEU', 'Ida', 'Neumann', 25.5, ['MA', 'SP'], []],
            ['SWA', 'Luis', 'Schwarz', 25.5, ['DE', 'EN'], []],
        ])->mapWithKeys(function ($l) use ($schule, $faecher) {
            $lehrkraft = $schule->lehrkraefte()->create(['kuerzel' => $l[0], 'vorname' => $l[1], 'nachname' => $l[2],
                'email' => strtolower($l[0]).'@demo-schule.test', 'soll_stunden' => $l[3]]);
            $lehrkraft->faecher()->sync(collect($l[4])->map(fn ($k) => $faecher[$k]->id));
            $lehrkraft->sperrzeiten()->createMany(collect($l[5])->map(fn ($s) => ['tag' => $s[0], 'stunde' => $s[1]]));

            return [$l[0] => $lehrkraft];
        });

        // Stundentafel je Klasse: Fach => [Lehrkraft, Wochenstunden], zusammen 28 Stunden.
        $stundentafeln = [
            'FI24a' => ['DE' => ['MUE', 2], 'EN' => ['SCH', 2], 'PO' => ['KOC', 2], 'SP' => ['FIS', 2], 'RE' => ['WAG', 1], 'MA' => ['WEB', 3], 'IT' => ['BEC', 6], 'AE' => ['HOF', 6], 'WI' => ['RIC', 2], 'NW' => ['SCR', 2]],
            'FI24b' => ['DE' => ['SWA', 2], 'EN' => ['RIC', 2], 'PO' => ['FIS', 2], 'SP' => ['NEU', 2], 'RE' => ['WAG', 1], 'MA' => ['KLE', 3], 'IT' => ['WOL', 6], 'AE' => ['KLE', 6], 'WI' => ['KOC', 2], 'NW' => ['WEB', 2]],
            'FI25a' => ['DE' => ['MUE', 2], 'EN' => ['SWA', 2], 'PO' => ['KOC', 2], 'SP' => ['FIS', 2], 'RE' => ['WAG', 1], 'MA' => ['NEU', 3], 'IT' => ['SCR', 6], 'AE' => ['WOL', 6], 'WI' => ['RIC', 2], 'NW' => ['BEC', 2]],
            'FI25b' => ['DE' => ['SCH', 2], 'EN' => ['SCH', 2], 'PO' => ['MUE', 2], 'SP' => ['NEU', 2], 'RE' => ['WAG', 1], 'MA' => ['WEB', 3], 'IT' => ['BEC', 6], 'AE' => ['HOF', 6], 'WI' => ['KOC', 2], 'NW' => ['SCR', 2]],
            'KB24' => ['DE' => ['SWA', 3], 'EN' => ['RIC', 3], 'PO' => ['FIS', 2], 'SP' => ['NEU', 2], 'RE' => ['WAG', 1], 'MA' => ['KLE', 3], 'WI' => ['KOC', 8], 'IT' => ['WOL', 4], 'AE' => ['HOF', 2]],
            'KB25' => ['DE' => ['MUE', 3], 'EN' => ['SWA', 3], 'PO' => ['MUE', 2], 'SP' => ['FIS', 2], 'RE' => ['WAG', 1], 'MA' => ['NEU', 3], 'WI' => ['RIC', 8], 'IT' => ['SCR', 4], 'NW' => ['WEB', 2]],
        ];

        $klassen = [];
        foreach ($stundentafeln as $name => $tafel) {
            $klasse = $klassen[$name] = $schule->klassen()->create(['name' => $name, 'benachrichtigung_email' => strtolower($name).'@verteiler.demo-schule.test']);
            foreach ($tafel as $fach => [$kuerzel, $stunden]) {
                $schule->unterrichte()->create(['klasse_id' => $klasse->id, 'fach_id' => $faecher[$fach]->id,
                    'lehrkraft_id' => $lehrkraefte[$kuerzel]->id, 'wochenstunden' => $stunden]);
                // Lehrbefähigung passend zur Stundentafel.
                $lehrkraefte[$kuerzel]->faecher()->syncWithoutDetaching([$faecher[$fach]->id]);
            }
        }

        // Je Klasse vier ausgedachte Schülerinnen und Schüler (für Fehlzeiten, Noten und die Schüler-App).
        $namen = [
            ['Lara', 'Brandt'], ['Emil', 'Vogel'], ['Sophie', 'Krause'], ['Mats', 'Lorenz'],
            ['Hanna', 'Böhm'], ['Jannik', 'Kaiser'], ['Mila', 'Franke'], ['Ole', 'Busch'],
            ['Greta', 'Simon'], ['Levi', 'Engel'], ['Nele', 'Winter'], ['Theo', 'Graf'],
            ['Pia', 'Berger'], ['Anton', 'Haas'], ['Frieda', 'Sommer'], ['Moritz', 'Lang'],
            ['Romy', 'Pohl'], ['Henri', 'Arnold'], ['Luisa', 'Kühn'], ['Karl', 'Roth'],
            ['Ella', 'Beck'], ['Juri', 'Lindner'], ['Marie', 'Seidel'], ['Erik', 'Jung'],
        ];
        $schueler = [];
        foreach (array_values($klassen) as $k => $klasse) {
            for ($i = 0; $i < 4; $i++) {
                [$vorname, $nachname] = $namen[$k * 4 + $i];
                $schueler[] = $schule->schueler()->create(['klasse_id' => $klasse->id, 'vorname' => $vorname,
                    'nachname' => $nachname, 'kennung' => sprintf('DEMO-S%03d', $k * 4 + $i + 1)]);
            }
        }
        // Lara Brandt (FI24a) ist die Demo-Schülerin für den Login "schueler".
        $lara = $schueler[0];

        // Noten: zwei freigegeben, eine noch nicht (die sieht Lara erst nach der Freigabe).
        $schule->noten()->createMany([
            ['schueler_id' => $lara->id, 'fach_id' => $faecher['MA']->id, 'lehrkraft_id' => $lehrkraefte['WEB']->id,
                'art' => 'klassenarbeit', 'bezeichnung' => 'Klassenarbeit 1: Terme', 'note' => 2,
                'datum' => today()->subWeeks(3)->format('Y-m-d'), 'freigegeben_am' => now()->subWeeks(2)],
            ['schueler_id' => $lara->id, 'fach_id' => $faecher['AE']->id, 'lehrkraft_id' => $lehrkraefte['HOF']->id,
                'art' => 'test', 'bezeichnung' => 'Test Schleifen', 'note' => 1,
                'datum' => today()->subWeeks(2)->format('Y-m-d'), 'freigegeben_am' => now()->subWeek()],
            ['schueler_id' => $lara->id, 'fach_id' => $faecher['MA']->id, 'lehrkraft_id' => $lehrkraefte['WEB']->id,
                'art' => 'test', 'bezeichnung' => 'Test Gleichungen', 'note' => 3,
                'datum' => today()->subDays(2)->format('Y-m-d'), 'freigegeben_am' => null],
        ]);

        // Zwei Klassenbuch-Stunden in FI24a, in denen Lara gefehlt hat (eine davon entschuldigt).
        foreach ([[today()->subWeekdays(6), 1, true], [today()->subWeekdays(2), 3, false]] as [$datum, $stunde, $entschuldigt]) {
            $eintrag = $schule->klassenbuchEintraege()->create(['klasse_id' => $klassen['FI24a']->id,
                'datum' => $datum->format('Y-m-d'), 'stunde' => $stunde, 'fach_id' => $faecher['MA']->id,
                'lehrkraft_id' => $lehrkraefte['WEB']->id, 'thema' => 'Lineare Gleichungen']);
            $eintrag->fehlzeiten()->create(['schule_id' => $schule->id, 'schueler_id' => $lara->id,
                'datum' => $eintrag->datum, 'stunde' => $stunde, 'entschuldigt' => $entschuldigt]);
        }

        // Zugänge für die Testnutzer aus infra/keycloak/schulorganisator-realm.json (Passwort jeweils "test").
        $schule->zugaenge()->createMany([
            ['benutzername' => 'schuladmin', 'rolle' => 'schuladmin'],
            ['benutzername' => 'schulleitung', 'rolle' => 'schulleitung'],
            ['benutzername' => 'planer', 'rolle' => 'stundenplaner'],
            ['benutzername' => 'sekretariat', 'rolle' => 'sekretariat'],
            ['benutzername' => 'lehrkraft', 'rolle' => 'lehrkraft', 'lehrkraft_id' => $lehrkraefte['WEB']->id],
            ['benutzername' => 'schueler', 'rolle' => 'schueler', 'schueler_id' => $lara->id],
        ]);
    }
}
