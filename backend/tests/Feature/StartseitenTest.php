<?php

namespace Tests\Feature;

use App\Models\Lehrkraft;
use App\Models\Planstunde;
use App\Models\Schule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Übersicht (Verwaltung), Mein Tag (Lehrkraft) und In-App-Benachrichtigungen. */
class StartseitenTest extends TestCase
{
    use RefreshDatabase;

    private Schule $schule;

    private Lehrkraft $krank;

    private Lehrkraft $vertretung;

    private Planstunde $stunde2;

    private Planstunde $stunde3;

    // Montag, 7. Dezember 2026
    private const MONTAG = '2026-12-07';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo('2026-12-07 12:00:00');
        $this->schule = Schule::create(['name' => 'Testschule']);
        $ma = $this->schule->faecher()->create(['kuerzel' => 'MA', 'name' => 'Mathematik']);
        $de = $this->schule->faecher()->create(['kuerzel' => 'DE', 'name' => 'Deutsch']);
        $neu = fn ($k, $v, $n) => $this->schule->lehrkraefte()->create(['kuerzel' => $k, 'vorname' => $v, 'nachname' => $n, 'soll_stunden' => 25]);
        $this->krank = $neu('BEC', 'Tim', 'Becker');
        $this->vertretung = $neu('ALB', 'Katrin', 'Albers');
        $a = $this->schule->klassen()->create(['name' => '7a', 'benachrichtigung_email' => 'eltern-7a@example.test']);
        $raum = $this->schule->raeume()->create(['name' => 'A104']);
        $plan = $this->schule->stundenplaene()->create(['status' => 'fertig', 'aktiv' => true, 'machbar' => true]);
        $maA = $this->schule->unterrichte()->create(['klasse_id' => $a->id, 'fach_id' => $ma->id, 'lehrkraft_id' => $this->krank->id, 'wochenstunden' => 2]);
        $deA = $this->schule->unterrichte()->create(['klasse_id' => $a->id, 'fach_id' => $de->id, 'lehrkraft_id' => $this->vertretung->id, 'wochenstunden' => 1]);
        $this->stunde2 = $plan->planstunden()->create(['unterricht_id' => $maA->id, 'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 2]);
        $this->stunde3 = $plan->planstunden()->create(['unterricht_id' => $maA->id, 'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 3]);
        $plan->planstunden()->create(['unterricht_id' => $deA->id, 'raum_id' => $raum->id, 'tag' => 1, 'stunde' => 1]);

        $this->schule->zugaenge()->create(['benutzername' => 'albers', 'rolle' => 'lehrkraft', 'lehrkraft_id' => $this->vertretung->id]);
        $this->schule->zugaenge()->create(['benutzername' => 'becker', 'rolle' => 'lehrkraft', 'lehrkraft_id' => $this->krank->id]);
        $this->schule->zugaenge()->create(['benutzername' => 'planer', 'rolle' => 'stundenplaner']);
        $this->schule->zugaenge()->create(['benutzername' => 'leitung', 'rolle' => 'schulleitung']);
    }

    private function url(string $pfad): string
    {
        return "/api/schulen/{$this->schule->id}/$pfad";
    }

    /** Becker meldet sich selbst ab, der Planer setzt Albers in der 2. Stunde ein, die 3. fällt aus. */
    private function vertretungenEintragen(): void
    {
        $this->als('becker')->postJson($this->url('abwesenheiten'), ['lehrkraft_id' => $this->krank->id, 'von' => self::MONTAG, 'bis' => '2026-12-09'])
            ->assertCreated();
        $this->als('planer')->postJson($this->url('vertretungen'), ['planstunde_id' => $this->stunde2->id, 'datum' => self::MONTAG,
            'art' => 'vertretung', 'vertretung_lehrkraft_id' => $this->vertretung->id])->assertCreated();
    }

    public function test_uebersicht_zeigt_kennzahlen_aufgaben_abwesende_und_versendetes(): void
    {
        $this->vertretungenEintragen();

        $antwort = $this->als('leitung')->getJson($this->url('uebersicht?datum='.self::MONTAG))->assertOk();

        $antwort->assertJsonPath('kennzahlen.vertretungen', 2)
            ->assertJsonPath('kennzahlen.offen', 1)
            ->assertJsonPath('kennzahlen.abwesend', 1)
            ->assertJsonPath('kennzahlen.lehrkraefte', 2)
            ->assertJsonPath('stundenplan.aktiv.machbar', true)
            ->assertJsonPath('abwesend.0.lehrkraft.kuerzel', 'BEC')
            ->assertJsonPath('abwesend.0.bis', '2026-12-09')
            ->assertJsonPath('aufgaben.0.art', 'vertretung_offen')
            ->assertJsonPath('aufgaben.0.titel', '1 Vertretung offen')
            ->assertJsonPath('aufgaben.0.text', '3. Stunde, Tim Becker')
            // Schulleitung darf Vertretungen nicht selbst regeln, nur ansehen.
            ->assertJsonPath('aufgaben.0.knopf', 'Ansehen')
            ->assertJsonPath('versendet.0.klasse', '7a')
            ->assertJsonPath('versendet.0.text', '2. Stunde Mathematik wird vertreten');
        $this->assertStringNotContainsString('grund', $antwort->getContent());

        // Für den Planer heißt derselbe Knopf "Lösen".
        $this->als('planer')->getJson($this->url('uebersicht?datum='.self::MONTAG))->assertJsonPath('aufgaben.0.knopf', 'Lösen');
    }

    public function test_ausfallquote_der_woche(): void
    {
        $this->vertretungenEintragen();
        $this->als('planer')->postJson($this->url('vertretungen'), ['planstunde_id' => $this->stunde3->id, 'datum' => self::MONTAG, 'art' => 'ausfall'])
            ->assertCreated();

        // 1 Ausfall bei 3 Plan-Stunden pro Woche.
        $this->als('planer')->getJson($this->url('uebersicht?datum=2026-12-10'))
            ->assertJsonPath('kennzahlen.ausfallquote', 33.3)
            ->assertJsonPath('kennzahlen.ausfallquote_vorwoche', 0);
    }

    public function test_lehrkraft_sieht_keine_uebersicht(): void
    {
        $this->als('albers')->getJson($this->url('uebersicht'))->assertForbidden();
    }

    public function test_mein_tag_zeigt_eigene_stunden_und_uebernommene_vertretungen(): void
    {
        $this->vertretungenEintragen();

        $antwort = $this->als('albers')->getJson($this->url('mein-tag?datum='.self::MONTAG))->assertOk()->json();

        $this->assertSame([1, 2], array_column($antwort['stunden'], 'stunde'));
        [$eigene, $vertretung] = $antwort['stunden'];
        $this->assertSame('unterricht', $eigene['art']);
        $this->assertSame('08:00', $eigene['beginn']);
        // 1. Stunde ist um 12 Uhr vorbei und hat noch keinen Klassenbuch-Eintrag.
        $this->assertTrue($eigene['eintrag_offen']);
        $this->assertSame('vertretung', $vertretung['art']);
        $this->assertSame('Tim Becker', $vertretung['fuer']);
        $this->assertSame('A104', $vertretung['raum']['name']);
        $this->assertSame(1, $antwort['zusatzstunden_im_monat']);
        $this->assertSame(2, $antwort['offene_eintraege']);

        // Nach dem Klassenbuch-Eintrag mit Anwesenheit ist die Stunde erledigt.
        $emma = $this->schule->schueler()->create(['vorname' => 'Emma', 'nachname' => 'Erfunden', 'klasse_id' => $eigene['klasse']['id']]);
        $this->als('albers')->postJson($this->url("klassen/{$eigene['klasse']['id']}/klassenbuch"),
            ['datum' => self::MONTAG, 'stunde' => 1, 'thema' => 'Balladen', 'fehlende_schueler' => [$emma->id]])->assertCreated();
        $this->als('albers')->getJson($this->url('mein-tag?datum='.self::MONTAG))
            ->assertJsonPath('stunden.0.klassenbuch.thema', 'Balladen')
            ->assertJsonPath('stunden.0.klassenbuch.fehlende_schueler', [$emma->id])
            ->assertJsonPath('stunden.0.eintrag_offen', false)
            ->assertJsonPath('offene_eintraege', 1);
    }

    public function test_mein_tag_nur_mit_vertretung_ohne_eigene_stunden(): void
    {
        $this->vertretungenEintragen();
        // Dienstag: Albers hat keinen eigenen Unterricht, übernimmt aber eine Stunde.
        $this->schule->stundenplaene()->first()->planstunden()->where('stunde', 1)->update(['tag' => 2]);

        $this->als('albers')->getJson($this->url('mein-tag?datum='.self::MONTAG))->assertOk()
            ->assertJsonCount(1, 'stunden')
            ->assertJsonPath('stunden.0.art', 'vertretung');
    }

    public function test_mein_tag_der_abwesenden_lehrkraft_zeigt_wer_vertritt(): void
    {
        $this->vertretungenEintragen();

        $this->als('becker')->getJson($this->url('mein-tag?datum='.self::MONTAG))->assertOk()
            ->assertJsonPath('abwesend', true)
            ->assertJsonPath('stunden.0.status', 'vertreten')
            ->assertJsonPath('stunden.0.vertreten_durch', 'Katrin Albers')
            ->assertJsonPath('stunden.1.status', 'ungeregelt')
            ->assertJsonPath('stunden.1.eintrag_offen', false)
            ->assertJsonPath('ausgefallen_im_monat', 1);
    }

    public function test_mein_tag_braucht_verknuepfte_lehrkraft(): void
    {
        $this->schule->zugaenge()->create(['benutzername' => 'ohne', 'rolle' => 'lehrkraft']);
        $this->als('ohne')->getJson($this->url('mein-tag'))->assertForbidden();
    }

    public function test_benachrichtigungen_gehen_nur_an_die_betroffenen(): void
    {
        $this->vertretungenEintragen();

        // Albers erfährt von ihrer neuen Vertretung.
        $albers = $this->als('albers')->getJson($this->url('benachrichtigungen'))->assertOk()
            ->assertJsonPath('ungelesen', 1)
            ->assertJsonPath('eintraege.0.art', 'vertretung_neu')
            ->assertJsonPath('eintraege.0.seite', 'meintag')
            ->assertJsonMissingPath('eintraege.0.benutzername');
        $this->assertStringContainsString('2. Stunde, 7a Mathematik', $albers->json('eintraege.0.titel'));

        // Der Planer erfährt von der Abwesenheit, ohne Grund.
        $this->als('planer')->getJson($this->url('benachrichtigungen'))
            ->assertJsonPath('ungelesen', 1)
            ->assertJsonPath('eintraege.0.art', 'abwesenheit_neu')
            ->assertJsonPath('eintraege.0.titel', 'Tim Becker ist vom 07.12. bis 09.12. abwesend');

        // Die Schulleitung bekommt nichts davon.
        $this->als('leitung')->getJson($this->url('benachrichtigungen'))->assertJsonPath('ungelesen', 0)->assertJsonCount(0, 'eintraege');

        // Gelesen markieren betrifft nur die eigenen.
        $this->als('albers')->postJson($this->url('benachrichtigungen/gelesen'))->assertNoContent();
        $this->als('albers')->getJson($this->url('benachrichtigungen'))->assertJsonPath('ungelesen', 0);
        $this->als('planer')->getJson($this->url('benachrichtigungen'))->assertJsonPath('ungelesen', 1);

        // Zurücknehmen der Vertretung meldet sich ebenfalls bei Albers.
        $id = $this->schule->vertretungen()->first()->id;
        $this->als('planer')->deleteJson($this->url("vertretungen/$id"))->assertNoContent();
        $this->als('albers')->getJson($this->url('benachrichtigungen'))
            ->assertJsonPath('ungelesen', 1)->assertJsonPath('eintraege.0.art', 'vertretung_entfernt');
    }

    public function test_benachrichtigungen_anderer_schulen_bleiben_verborgen(): void
    {
        $this->vertretungenEintragen();
        $andere = Schule::create(['name' => 'Andere']);
        $andere->zugaenge()->create(['benutzername' => 'albers', 'rolle' => 'lehrkraft']);

        $this->als('albers')->getJson("/api/schulen/{$andere->id}/benachrichtigungen")
            ->assertOk()->assertJsonPath('ungelesen', 0)->assertJsonCount(0, 'eintraege');
    }
}
