<?php

namespace Tests\Feature;

use App\Models\Schule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StammdatenTest extends TestCase
{
    use RefreshDatabase;

    public function test_stammdaten_einer_schule_anlegen(): void
    {
        $schule = $this->postJson('/api/schulen', ['name' => 'Testschule', 'tage_pro_woche' => 5, 'stunden_pro_tag' => 8])
            ->assertCreated()->json();

        $fach = $this->postJson("/api/schulen/{$schule['id']}/faecher", ['kuerzel' => 'MA', 'name' => 'Mathematik'])
            ->assertCreated()->json();
        $klasse = $this->postJson("/api/schulen/{$schule['id']}/klassen", ['name' => '5a'])->assertCreated()->json();

        $lehrkraft = $this->postJson("/api/schulen/{$schule['id']}/lehrkraefte", [
            'kuerzel' => 'TST', 'vorname' => 'Test', 'nachname' => 'Person', 'soll_stunden' => 25.5,
            'fach_ids' => [$fach['id']],
            'sperrzeiten' => [['tag' => 1, 'stunde' => 1], ['tag' => 1, 'stunde' => 1]],
        ])->assertCreated()
            ->assertJsonPath('faecher.0.kuerzel', 'MA')
            ->assertJsonCount(1, 'sperrzeiten')
            ->json();

        $this->postJson("/api/schulen/{$schule['id']}/unterrichte", [
            'klasse_id' => $klasse['id'], 'fach_id' => $fach['id'], 'lehrkraft_id' => $lehrkraft['id'], 'wochenstunden' => 4,
        ])->assertCreated()->assertJsonPath('fach.kuerzel', 'MA');

        $this->getJson("/api/schulen/{$schule['id']}/unterrichte")->assertOk()->assertJsonCount(1);
    }

    public function test_kuerzel_ist_pro_schule_eindeutig(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $schule->faecher()->create(['kuerzel' => 'DE', 'name' => 'Deutsch']);

        $this->postJson("/api/schulen/{$schule->id}/faecher", ['kuerzel' => 'DE', 'name' => 'Deutsch'])
            ->assertUnprocessable()->assertJsonValidationErrors('kuerzel');

        $andere = Schule::create(['name' => 'B']);
        $this->postJson("/api/schulen/{$andere->id}/faecher", ['kuerzel' => 'DE', 'name' => 'Deutsch'])->assertCreated();
    }

    public function test_schulen_sehen_keine_daten_anderer_schulen(): void
    {
        $eigene = Schule::create(['name' => 'Eigene']);
        $fremde = Schule::create(['name' => 'Fremde']);
        $fremdeLehrkraft = $fremde->lehrkraefte()->create(['kuerzel' => 'FRE', 'vorname' => 'F', 'nachname' => 'X']);
        $fremdesFach = $fremde->faecher()->create(['kuerzel' => 'MA', 'name' => 'Mathe']);

        // Fremde Lehrkraft über die eigene Schule ändern oder löschen: nicht gefunden.
        $this->putJson("/api/schulen/{$eigene->id}/lehrkraefte/{$fremdeLehrkraft->id}", [
            'kuerzel' => 'NEU', 'vorname' => 'N', 'nachname' => 'N',
        ])->assertNotFound();
        $this->deleteJson("/api/schulen/{$eigene->id}/lehrkraefte/{$fremdeLehrkraft->id}")->assertNotFound();

        // Fach einer fremden Schule darf nicht zugeordnet werden.
        $this->postJson("/api/schulen/{$eigene->id}/lehrkraefte", [
            'kuerzel' => 'EIG', 'vorname' => 'E', 'nachname' => 'Y', 'fach_ids' => [$fremdesFach->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('fach_ids.0');
    }
}
