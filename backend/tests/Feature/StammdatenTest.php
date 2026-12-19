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
        $schule = $this->als('bea', ['betreiber'])
            ->postJson('/api/schulen', ['name' => 'Testschule', 'tage_pro_woche' => 5, 'stunden_pro_tag' => 8, 'schuladmin_benutzername' => 'planer'])
            ->assertCreated()->json();
        Schule::find($schule['id'])->zugaenge()->create(['benutzername' => 'planer', 'rolle' => 'stundenplaner']);
        $this->als('planer');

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

    public function test_unterricht_nur_mit_lehrbefaehigung(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $ma = $schule->faecher()->create(['kuerzel' => 'MA', 'name' => 'Mathematik']);
        $klasse = $schule->klassen()->create(['name' => '5a']);
        $lehrkraft = $schule->lehrkraefte()->create(['kuerzel' => 'DEU', 'vorname' => 'D', 'nachname' => 'E']);

        $this->alsRolle($schule, 'stundenplaner')->postJson("/api/schulen/{$schule->id}/unterrichte", [
            'klasse_id' => $klasse->id, 'fach_id' => $ma->id, 'lehrkraft_id' => $lehrkraft->id, 'wochenstunden' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('lehrkraft_id');
    }

    public function test_namen_ohne_markdown_und_html(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $this->alsRolle($schule, 'stundenplaner');
        foreach (['[Jetzt bestätigen](https://phish.example)', '<b>7a</b>', '**7a**'] as $name) {
            $this->postJson("/api/schulen/{$schule->id}/klassen", ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
        }
        $this->postJson("/api/schulen/{$schule->id}/klassen", ['name' => 'FI 24/a (Müller & Co.)'])->assertCreated();
    }

    public function test_loeschen_mit_abhaengigkeiten_gibt_verstaendliche_meldung(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $ma = $schule->faecher()->create(['kuerzel' => 'MA', 'name' => 'Mathematik']);
        $klasse = $schule->klassen()->create(['name' => '5a']);
        $raum = $schule->raeume()->create(['name' => 'R1']);
        $lehrkraft = $schule->lehrkraefte()->create(['kuerzel' => 'MAT', 'vorname' => 'M', 'nachname' => 'T']);
        $unterricht = $schule->unterrichte()->create(['klasse_id' => $klasse->id, 'fach_id' => $ma->id, 'lehrkraft_id' => $lehrkraft->id, 'wochenstunden' => 1]);
        $plan = $schule->stundenplaene()->create(['status' => 'fertig', 'aktiv' => true]);
        $plan->planstunden()->create(['unterricht_id' => $unterricht->id, 'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 1]);
        $basis = "/api/schulen/{$schule->id}";
        $this->alsRolle($schule, 'stundenplaner');

        $this->deleteJson("$basis/unterrichte/{$unterricht->id}")->assertUnprocessable();
        $this->deleteJson("$basis/raeume/{$raum->id}")->assertUnprocessable();
        $this->deleteJson("$basis/lehrkraefte/{$lehrkraft->id}")->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'Unterrichte'));
        $this->deleteJson("$basis/faecher/{$ma->id}")->assertUnprocessable();
        $this->deleteJson("$basis/klassen/{$klasse->id}")->assertUnprocessable();
        $this->assertSame(1, $plan->planstunden()->count());
        $this->deleteJson("$basis/raeume/abc")->assertNotFound();
    }

    public function test_kuerzel_ist_pro_schule_eindeutig(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $schule->faecher()->create(['kuerzel' => 'DE', 'name' => 'Deutsch']);

        $this->alsRolle($schule, 'stundenplaner', benutzername: 'planer')->postJson("/api/schulen/{$schule->id}/faecher", ['kuerzel' => 'DE', 'name' => 'Deutsch'])
            ->assertUnprocessable()->assertJsonValidationErrors('kuerzel');

        $andere = Schule::create(['name' => 'B']);
        $this->alsRolle($andere, 'stundenplaner', benutzername: 'planer')->postJson("/api/schulen/{$andere->id}/faecher", ['kuerzel' => 'DE', 'name' => 'Deutsch'])->assertCreated();
    }

    public function test_schulen_sehen_keine_daten_anderer_schulen(): void
    {
        $eigene = Schule::create(['name' => 'Eigene']);
        $fremde = Schule::create(['name' => 'Fremde']);
        $fremdeLehrkraft = $fremde->lehrkraefte()->create(['kuerzel' => 'FRE', 'vorname' => 'F', 'nachname' => 'X']);
        $fremdesFach = $fremde->faecher()->create(['kuerzel' => 'MA', 'name' => 'Mathe']);
        $this->alsRolle($eigene, 'stundenplaner');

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
