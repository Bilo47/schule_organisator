<?php

namespace Tests\Feature;

use App\Models\Schule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Logins mit Lehrkräften und Schülern verknüpfen (Schuladmin). */
class ZugaengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_schueler_und_lehrkraft_verknuepfen_und_doppelte_ablehnen(): void
    {
        $schule = Schule::create(['name' => 'Testschule']);
        $klasse = $schule->klassen()->create(['name' => '8a']);
        $lara = $schule->schueler()->create(['klasse_id' => $klasse->id, 'vorname' => 'Lara', 'nachname' => 'Brandt']);
        $emil = $schule->schueler()->create(['klasse_id' => $klasse->id, 'vorname' => 'Emil', 'nachname' => 'Vogel']);
        $lehrkraft = $schule->lehrkraefte()->create(['kuerzel' => 'WEB', 'vorname' => 'C', 'nachname' => 'Weber']);
        $url = "/api/schulen/{$schule->id}/zugaenge";
        $this->alsRolle($schule, 'schuladmin');

        $this->postJson($url, ['benutzername' => 'lara', 'rolle' => 'schueler'])->assertUnprocessable();
        $this->postJson($url, ['benutzername' => 'lara', 'rolle' => 'schueler', 'schueler_id' => $lara->id])->assertCreated()
            ->assertJsonPath('schueler.vorname', 'Lara');
        // Wiederholen ist harmlos, ein anderer Schüler für denselben Login nicht.
        $this->postJson($url, ['benutzername' => 'lara', 'rolle' => 'schueler', 'schueler_id' => $lara->id])->assertCreated();
        $this->postJson($url, ['benutzername' => 'lara', 'rolle' => 'schueler', 'schueler_id' => $emil->id])->assertUnprocessable();
        // Lara bekommt keinen zweiten Login.
        $this->postJson($url, ['benutzername' => 'lara2', 'rolle' => 'schueler', 'schueler_id' => $lara->id])->assertUnprocessable();

        $this->postJson($url, ['benutzername' => 'weber', 'rolle' => 'lehrkraft', 'lehrkraft_id' => (string) $lehrkraft->id])->assertCreated();
        $this->postJson($url, ['benutzername' => 'weber', 'rolle' => 'lehrkraft', 'lehrkraft_id' => $lehrkraft->id])->assertCreated();

        $this->getJson($url)->assertOk()->assertJsonCount(3)->assertJsonFragment(['vorname' => 'Lara']);

        // Danach sieht Lara ihre Schüler-App.
        $this->als('lara')->getJson('/api/me/stundenplan')->assertOk()->assertJsonPath('schueler.vorname', 'Lara');
    }
}
