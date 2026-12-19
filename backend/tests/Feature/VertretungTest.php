<?php

namespace Tests\Feature;

use App\Models\Lehrkraft;
use App\Models\Planstunde;
use App\Models\Schule;
use App\Models\Vertretung;
use App\Notifications\VertretungMitteilung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VertretungTest extends TestCase
{
    use RefreshDatabase;

    private Schule $schule;

    private Lehrkraft $krank;

    private Lehrkraft $mitFach;

    private Lehrkraft $ohneFach;

    private Lehrkraft $belegt;

    private Planstunde $stunde;

    // Montag, 7. Dezember 2026
    private const MONTAG = '2026-12-07';

    protected function setUp(): void
    {
        parent::setUp();
        $this->schule = Schule::create(['name' => 'Testschule']);
        $ma = $this->schule->faecher()->create(['kuerzel' => 'MA', 'name' => 'Mathematik']);
        $de = $this->schule->faecher()->create(['kuerzel' => 'DE', 'name' => 'Deutsch']);
        $neu = fn ($k) => $this->schule->lehrkraefte()->create(['kuerzel' => $k, 'vorname' => $k, 'nachname' => 'Test', 'soll_stunden' => 25]);
        $this->krank = $neu('KRA');
        $this->mitFach = $neu('MIT');
        $this->ohneFach = $neu('OHN');
        $this->belegt = $neu('BEL');
        $this->mitFach->faecher()->sync([$ma->id]);

        $a = $this->schule->klassen()->create(['name' => '7a', 'benachrichtigung_email' => 'eltern-7a@example.test']);
        $b = $this->schule->klassen()->create(['name' => '7b']);
        $raum = $this->schule->raeume()->create(['name' => 'R1']);
        $plan = $this->schule->stundenplaene()->create(['status' => 'fertig', 'aktiv' => true, 'machbar' => true]);

        $maA = $this->schule->unterrichte()->create(['klasse_id' => $a->id, 'fach_id' => $ma->id, 'lehrkraft_id' => $this->krank->id, 'wochenstunden' => 1]);
        $deB = $this->schule->unterrichte()->create(['klasse_id' => $b->id, 'fach_id' => $de->id, 'lehrkraft_id' => $this->belegt->id, 'wochenstunden' => 1]);
        $this->stunde = $plan->planstunden()->create(['unterricht_id' => $maA->id, 'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 2]);
        $plan->planstunden()->create(['unterricht_id' => $deB->id, 'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 2]);

        $this->alsRolle($this->schule, 'stundenplaner');
        $this->postJson("/api/schulen/{$this->schule->id}/abwesenheiten", [
            'lehrkraft_id' => $this->krank->id, 'von' => self::MONTAG, 'bis' => '2026-12-09',
        ])->assertCreated()->assertJsonMissingPath('grund');
    }

    public function test_vertretungsplan_zeigt_betroffene_stunden_und_vorschlaege(): void
    {
        $antwort = $this->getJson("/api/schulen/{$this->schule->id}/vertretungsplan?datum=".self::MONTAG)
            ->assertOk()->assertJsonCount(1)->json();

        $this->assertSame($this->stunde->id, $antwort[0]['planstunde']['id']);
        $vorschlaege = collect($antwort[0]['vorschlaege']);
        // Wer das Fach hat, steht oben. Wer selbst unterrichtet oder krank ist, fehlt.
        $this->assertSame(['MIT', 'OHN'], $vorschlaege->pluck('kuerzel')->all());
        $this->assertTrue($vorschlaege[0]['hat_fach']);
    }

    public function test_an_einem_anderen_wochentag_kein_bedarf(): void
    {
        $this->getJson("/api/schulen/{$this->schule->id}/vertretungsplan?datum=2026-12-08")->assertOk()->assertJsonCount(0);
    }

    public function test_vertretung_eintragen_benachrichtigt_klasse_und_zaehlt_in_abrechnung(): void
    {
        Notification::fake();

        $this->postJson("/api/schulen/{$this->schule->id}/vertretungen", [
            'planstunde_id' => $this->stunde->id, 'datum' => self::MONTAG, 'art' => 'vertretung',
            'vertretung_lehrkraft_id' => $this->mitFach->id,
        ])->assertCreated()->assertJsonPath('vertretung_lehrkraft.kuerzel', 'MIT');

        Notification::assertSentTo(new AnonymousNotifiable, VertretungMitteilung::class,
            fn ($n, $kanaele, $empfaenger) => $empfaenger->routes['mail'] === 'eltern-7a@example.test');

        // Ein zweites Mal für dieselbe Stunde geht nicht.
        $this->postJson("/api/schulen/{$this->schule->id}/vertretungen", [
            'planstunde_id' => $this->stunde->id, 'datum' => self::MONTAG, 'art' => 'ausfall',
        ])->assertUnprocessable();

        $abrechnung = collect($this->getJson("/api/schulen/{$this->schule->id}/abrechnung?monat=2026-12")->assertOk()->json('lehrkraefte'))
            ->keyBy('kuerzel');
        $this->assertSame(1, $abrechnung['KRA']['ausgefallen']);
        $this->assertSame(-1, $abrechnung['KRA']['saldo']);
        $this->assertSame(1, $abrechnung['MIT']['zusatzstunden']);
        $this->assertSame(1, $abrechnung['MIT']['saldo']);
        $this->assertSame(0, $this->getJson("/api/schulen/{$this->schule->id}/abrechnung?monat=2026-11")->json('lehrkraefte.0.zusatzstunden'));
    }

    public function test_belegte_lehrkraft_kann_nicht_vertreten(): void
    {
        $this->postJson("/api/schulen/{$this->schule->id}/vertretungen", [
            'planstunde_id' => $this->stunde->id, 'datum' => self::MONTAG, 'art' => 'vertretung',
            'vertretung_lehrkraft_id' => $this->belegt->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('vertretung_lehrkraft_id');
    }

    public function test_zurueckgenommene_vertretung_bleibt_gespeichert(): void
    {
        $id = $this->postJson("/api/schulen/{$this->schule->id}/vertretungen", [
            'planstunde_id' => $this->stunde->id, 'datum' => self::MONTAG, 'art' => 'ausfall',
        ])->assertCreated()->json('id');

        $this->deleteJson("/api/schulen/{$this->schule->id}/vertretungen/{$id}")->assertNoContent();

        $this->assertSoftDeleted('vertretungen', ['id' => $id]);
        $this->assertSame(1, Vertretung::withTrashed()->count());
    }

    public function test_mail_macht_aus_namen_keine_links(): void
    {
        $this->mitFach->update(['vorname' => '[Jetzt', 'nachname' => 'bestätigen](https://phish.example)']);
        $id = $this->postJson("/api/schulen/{$this->schule->id}/vertretungen", [
            'planstunde_id' => $this->stunde->id, 'datum' => self::MONTAG, 'art' => 'vertretung',
            'vertretung_lehrkraft_id' => $this->mitFach->id,
        ])->assertCreated()->json('id');

        $html = (string) (new VertretungMitteilung(Vertretung::find($id)))->toMail(new AnonymousNotifiable)->render();
        $this->assertStringNotContainsString('href="https://phish.example"', $html);
    }

    public function test_lehrkraft_meldet_nur_sich_selbst_krank(): void
    {
        $basis = "/api/schulen/{$this->schule->id}/abwesenheiten";
        $this->alsRolle($this->schule, 'lehrkraft', $this->mitFach->id, 'mit');

        $this->postJson($basis, ['lehrkraft_id' => $this->ohneFach->id, 'von' => self::MONTAG, 'bis' => self::MONTAG])->assertForbidden();
        $this->postJson($basis, ['lehrkraft_id' => $this->mitFach->id, 'von' => self::MONTAG, 'bis' => self::MONTAG])->assertCreated();
        $this->getJson("/api/schulen/{$this->schule->id}/abrechnung?monat=2026-12")->assertOk()
            ->assertJsonCount(1, 'lehrkraefte')->assertJsonPath('lehrkraefte.0.kuerzel', 'MIT');
    }
}
