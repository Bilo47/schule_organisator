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
        $this->postJson($url, ['datum' => '2026-12-07', 'stunde' => 1, 'thema' => 'Bruchrechnung, Teil 2', 'fehlende' => 'Max'])->assertCreated();

        $this->getJson($url)->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.thema', 'Bruchrechnung, Teil 2')
            ->assertJsonPath('0.lehrkraft.kuerzel', 'MAT');
    }
}
