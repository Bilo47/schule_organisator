<?php

namespace Tests\Feature;

use App\Models\Schule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** CSV-Import der Schülerliste (#105, Vorstufe zum Untis-Import). */
class SchuelerImportTest extends TestCase
{
    use RefreshDatabase;

    private Schule $schule;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->schule = Schule::create(['name' => 'Testschule']);
        $this->schule->klassen()->create(['name' => '8a']);
        $this->schule->klassen()->create(['name' => '8b']);
        $this->url = "/api/schulen/{$this->schule->id}/schueler-import";
        $this->alsRolle($this->schule, 'sekretariat');
    }

    public function test_probelauf_speichert_nichts_und_import_legt_an(): void
    {
        $csv = "\xEF\xBB\xBFNachname;Vorname;Klasse;Kennung;Benutzername\nBrandt;Lara;8a;S001;lara.brandt\nVogel;Emil;8B;S002;\n\n";

        $this->postJson($this->url, ['csv' => $csv, 'probelauf' => true])->assertOk()
            ->assertJsonPath('probelauf', true)->assertJsonPath('neu', 2)->assertJsonPath('logins', 1)
            ->assertJsonPath('zeilen.1.klasse', '8b');
        $this->assertSame(0, $this->schule->schueler()->count());

        $this->postJson($this->url, ['csv' => $csv])->assertOk()->assertJsonPath('neu', 2);
        $lara = $this->schule->schueler()->where('kennung', 'S001')->first();
        $this->assertSame('Lara', $lara->vorname);
        $this->assertTrue($this->schule->zugaenge()->where(['benutzername' => 'lara.brandt', 'rolle' => 'schueler', 'schueler_id' => $lara->id])->exists());

        // Zweiter Import: gleiche Daten unverändert, Klassenwechsel über die Kennung.
        $neu = "Nachname,Vorname,Klasse,Kennung\nBrandt,Lara,8b,S001\nVogel,Emil,8b,S002\n";
        $this->postJson($this->url, ['csv' => $neu])->assertOk()
            ->assertJsonPath('neu', 0)->assertJsonPath('aktualisiert', 1)->assertJsonPath('unveraendert', 1);
        $this->assertSame('8b', $lara->fresh()->klasse->name);
        $this->assertSame(2, $this->schule->schueler()->count());
    }

    public function test_ohne_kennung_keine_doppelten(): void
    {
        $csv = "Nachname\tVorname\tKlasse\nKrause\tSophie\t8a\n";
        $this->postJson($this->url, ['csv' => $csv])->assertOk()->assertJsonPath('neu', 1);
        $this->postJson($this->url, ['csv' => $csv])->assertOk()->assertJsonPath('neu', 0)->assertJsonPath('unveraendert', 1);
    }

    public function test_fehler_pro_zeile_und_nichts_gespeichert(): void
    {
        $csv = "Nachname;Vorname;Klasse;Kennung\nBrandt;Lara;8a;S001\nVogel;<b>Emil</b>;8a;S002\nKrause;Sophie;9z;S003\nLang;Moritz;8a;S001\n";
        $antwort = $this->postJson($this->url, ['csv' => $csv])->assertUnprocessable();
        $text = json_encode($antwort->json('errors'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Zeile 3', $text);
        $this->assertStringContainsString('9z', $text);
        $this->assertStringContainsString('doppelt', $text);
        $this->assertArrayNotHasKey('zeile_2', $antwort->json('errors'));
        $this->assertSame(0, $this->schule->schueler()->count());

        $this->postJson($this->url, ['csv' => "Name;Klasse\nX;8a"])->assertUnprocessable()->assertJsonFragment(['message' => 'Die Datei enthält Fehler. Es wurde nichts gespeichert.']);
    }

    public function test_benutzername_eines_anderen_schuelers_wird_abgelehnt(): void
    {
        $this->postJson($this->url, ['csv' => "Nachname;Vorname;Klasse;Kennung;Benutzername\nBrandt;Lara;8a;S001;lara"])->assertOk();
        $this->postJson($this->url, ['csv' => "Nachname;Vorname;Klasse;Kennung;Benutzername\nVogel;Emil;8a;S002;lara"])
            ->assertUnprocessable();
    }

    public function test_lehrkraft_darf_nicht_importieren(): void
    {
        $this->alsRolle($this->schule, 'lehrkraft')->postJson($this->url, ['csv' => "Nachname;Vorname;Klasse\nA;B;8a"])->assertForbidden();
    }
}
