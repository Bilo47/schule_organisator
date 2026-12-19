<?php

namespace Tests\Feature;

use App\Models\Schule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KlassenbuchTest extends TestCase
{
    use RefreshDatabase;

    public function test_eintrag_anlegen_und_ueberschreiben(): void
    {
        $schule = Schule::create(['name' => 'Testschule']);
        $klasse = $schule->klassen()->create(['name' => '8c']);
        $url = "/api/schulen/{$schule->id}/klassen/{$klasse->id}/klassenbuch";
        $lehrkraft = $schule->lehrkraefte()->create(['kuerzel' => 'MAT', 'vorname' => 'M', 'nachname' => 'T']);
        $this->alsRolle($schule, 'lehrkraft', $lehrkraft->id);

        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 1, 'thema' => 'Bruchrechnung'])->assertCreated();
        $max = $schule->schueler()->create(['klasse_id' => $klasse->id, 'vorname' => 'Max', 'nachname' => 'M']);
        $ida = $schule->schueler()->create(['klasse_id' => $klasse->id, 'vorname' => 'Ida', 'nachname' => 'I']);
        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 1, 'thema' => 'Bruchrechnung, Teil 2',
            'fehlende_schueler' => [$max->id, $ida->id]])->assertCreated();

        $this->getJson($url)->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.thema', 'Bruchrechnung, Teil 2')
            ->assertJsonPath('0.lehrkraft.kuerzel', 'MAT')
            ->assertJsonCount(2, '0.fehlzeiten');

        // Entschuldigung bleibt beim erneuten Speichern erhalten; wer nicht mehr fehlt, wird entfernt.
        $fehlzeit = $max->fehlzeiten()->first();
        $this->putJson("/api/schulen/{$schule->id}/fehlzeiten/{$fehlzeit->id}", ['entschuldigt' => true])->assertOk();
        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 1, 'thema' => 'Bruchrechnung, Teil 2',
            'fehlende_schueler' => [$max->id]])->assertCreated()->assertJsonCount(1, 'fehlzeiten');
        $this->assertTrue($max->fehlzeiten()->first()->entschuldigt);
        $this->assertSame(0, $ida->fehlzeiten()->count());

        // Ohne Angabe bleiben die Fehlzeiten unverändert.
        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 1, 'thema' => 'Teil 3'])->assertJsonCount(1, 'fehlzeiten');
    }

    public function test_fehlende_nur_aus_der_eigenen_klasse_und_kein_freitext(): void
    {
        $schule = Schule::create(['name' => 'Testschule']);
        $klasse = $schule->klassen()->create(['name' => '8c']);
        $andere = $schule->klassen()->create(['name' => '9a']);
        $fremd = $schule->schueler()->create(['klasse_id' => $andere->id, 'vorname' => 'Fremd', 'nachname' => 'F']);
        $lehrkraft = $schule->lehrkraefte()->create(['kuerzel' => 'MAT', 'vorname' => 'M', 'nachname' => 'T']);
        $this->alsRolle($schule, 'lehrkraft', $lehrkraft->id);
        $url = "/api/schulen/{$schule->id}/klassen/{$klasse->id}/klassenbuch";

        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 1, 'thema' => 'X', 'fehlende_schueler' => [$fremd->id]])
            ->assertUnprocessable();
        // Ein altes Freitextfeld wird ignoriert und nirgends gespeichert.
        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 2, 'thema' => 'X', 'fehlende' => 'Max, krank'])
            ->assertCreated()->assertJsonMissingPath('fehlende');
    }
}
