<?php

namespace Tests\Feature;

use App\Models\Schule;
use Database\Seeders\DemoSchuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Schüler-App (#106, #107): nur eigene Daten, nur freigegebene Noten, keine Daten anderer. */
class SchuelerAppTest extends TestCase
{
    use RefreshDatabase;

    private Schule $schule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSchuleSeeder::class);
        $this->schule = Schule::first();
    }

    private function aktiverPlan(): array
    {
        $s = $this->schule;
        $plan = $s->stundenplaene()->create(['status' => 'fertig', 'aktiv' => true, 'machbar' => true]);
        $fi24a = $s->klassen()->where('name', 'FI24a')->first();
        $fi24b = $s->klassen()->where('name', 'FI24b')->first();
        $raum = $s->raeume()->first();
        $eigene = $plan->planstunden()->create(['unterricht_id' => $s->unterrichte()->where('klasse_id', $fi24a->id)->first()->id,
            'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 1]);
        $fremde = $plan->planstunden()->create(['unterricht_id' => $s->unterrichte()->where('klasse_id', $fi24b->id)->first()->id,
            'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 1]);

        return [$eigene, $fremde];
    }

    public function test_stundenplan_nur_eigene_klasse_ohne_private_lehrerdaten(): void
    {
        [$eigene] = $this->aktiverPlan();

        $antwort = $this->als('schueler')->getJson('/api/me/stundenplan')->assertOk()
            ->assertJsonPath('schueler.vorname', 'Lara')
            ->assertJsonPath('schueler.klasse', 'FI24a')
            ->assertJsonPath('plan_vorhanden', true)
            ->assertJsonCount(1, 'stunden')
            ->assertJsonPath('stunden.0.planstunde_id', $eigene->id);

        $text = $antwort->getContent();
        $this->assertStringNotContainsString('@', $text, 'Keine E-Mail-Adressen in der Schüler-API.');
        $this->assertStringNotContainsString('soll_stunden', $text);
        $this->assertStringNotContainsString('vorname":"Anna', $text);
    }

    public function test_ohne_aktiven_plan(): void
    {
        $this->als('schueler')->getJson('/api/me/stundenplan')->assertOk()
            ->assertJsonPath('plan_vorhanden', false)->assertJsonCount(0, 'stunden');
        $this->als('schueler')->getJson('/api/me/vertretungen')->assertOk()->assertJsonCount(0);
    }

    public function test_vertretungen_nur_eigene_klasse(): void
    {
        [$eigene, $fremde] = $this->aktiverPlan();
        $montag = today()->next('Monday')->format('Y-m-d');
        $s = $this->schule;
        $vertreter = $s->lehrkraefte()->where('kuerzel', 'NEU')->first();
        $s->vertretungen()->create(['planstunde_id' => $eigene->id, 'datum' => $montag, 'lehrkraft_id' => $eigene->unterricht->lehrkraft_id,
            'vertretung_lehrkraft_id' => $vertreter->id, 'art' => 'vertretung', 'bemerkung' => 'intern']);
        $s->vertretungen()->create(['planstunde_id' => $fremde->id, 'datum' => $montag, 'lehrkraft_id' => $fremde->unterricht->lehrkraft_id,
            'art' => 'ausfall']);

        $antwort = $this->als('schueler')->getJson('/api/me/vertretungen')->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.art', 'vertretung')
            ->assertJsonPath('0.vertretung.kuerzel', 'NEU')
            ->assertJsonPath('0.datum', $montag);
        $this->assertStringNotContainsString('intern', $antwort->getContent());
        $this->assertStringNotContainsString('lehrkraft_id', $antwort->getContent());
    }

    public function test_nur_freigegebene_noten(): void
    {
        $this->als('schueler')->getJson('/api/me/noten')->assertOk()
            ->assertJsonCount(2)
            ->assertJsonMissing(['bezeichnung' => 'Test Gleichungen']);

        $note = $this->schule->noten()->where('bezeichnung', 'Test Gleichungen')->first();
        $note->update(['freigegeben_am' => now()]);
        $this->als('schueler')->getJson('/api/me/noten')->assertJsonCount(3);
    }

    public function test_fehlzeiten_mit_zusammenfassung(): void
    {
        $this->als('schueler')->getJson('/api/me/fehlzeiten')->assertOk()
            ->assertJsonPath('stunden', 2)
            ->assertJsonPath('entschuldigt', 1)
            ->assertJsonPath('unentschuldigt', 1)
            ->assertJsonPath('liste.0.fach', 'MA');
    }

    public function test_keine_fremde_id_abfragbar_und_kein_zugriff_auf_schulrouten(): void
    {
        $anderer = $this->schule->schueler()->where('vorname', 'Emil')->first();
        // Parameter werden ignoriert: es kommen immer Laras Daten.
        $this->als('schueler')->getJson("/api/me/stundenplan?schueler_id={$anderer->id}")->assertJsonPath('schueler.vorname', 'Lara');
        $this->als('schueler')->getJson("/api/schulen/{$this->schule->id}/schueler")->assertForbidden();
        $this->als('schueler')->getJson("/api/schulen/{$this->schule->id}/klassen")->assertForbidden();
    }

    public function test_hausaufgaben_nur_eigene_klasse_und_aktuell(): void
    {
        $s = $this->schule;
        $fi24a = $s->klassen()->where('name', 'FI24a')->first();
        $fi24b = $s->klassen()->where('name', 'FI24b')->first();
        $de = $s->faecher()->where('kuerzel', 'DE')->first();
        foreach ([[$fi24a, today(), 'S. 84, Aufgabe 2'], [$fi24b, today(), 'Fremde Klasse'], [$fi24a, today()->subDays(30), 'Alt']] as [$klasse, $datum, $text]) {
            $s->klassenbuchEintraege()->create(['klasse_id' => $klasse->id, 'datum' => $datum->format('Y-m-d'), 'stunde' => 8,
                'fach_id' => $de->id, 'thema' => 'Gedichte', 'hausaufgaben' => $text]);
        }

        $this->als('schueler')->getJson('/api/me/hausaufgaben')->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.hausaufgaben', 'S. 84, Aufgabe 2')
            ->assertJsonPath('0.fach.name', 'Deutsch');
    }
}
