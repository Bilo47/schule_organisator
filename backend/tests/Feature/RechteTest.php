<?php

namespace Tests\Feature;

use App\Models\Schule;
use Database\Seeders\DemoSchuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Sichert die Rechtematrix ab (#101): jede Route mit jeder Rolle, und Schule A sieht nie Daten von Schule B.
 */
class RechteTest extends TestCase
{
    use RefreshDatabase;

    private Schule $schule;

    /** @var array<string,int> Werte für die Routen-Parameter */
    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        // Die Matrix schickt hunderte Anfragen; die Drosselung hat eigene Tests.
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(DemoSchuleSeeder::class);
        $this->schule = Schule::first();
        $s = $this->schule;
        $plan = $s->stundenplaene()->create(['status' => 'fertig', 'aktiv' => true, 'machbar' => true]);
        $unterricht = $s->unterrichte()->first();
        $planstunde = $plan->planstunden()->create(['unterricht_id' => $unterricht->id, 'raum_id' => $s->raeume()->first()->id, 'tag' => 1, 'stunde' => 1]);
        $abwesenheit = $s->abwesenheiten()->create(['lehrkraft_id' => $unterricht->lehrkraft_id, 'von' => '2026-12-07', 'bis' => '2026-12-07']);
        $vertretung = $s->vertretungen()->create(['planstunde_id' => $planstunde->id, 'datum' => '2026-12-07',
            'lehrkraft_id' => $unterricht->lehrkraft_id, 'art' => 'ausfall']);

        $this->ids = [
            'schule' => $s->id,
            'fach' => $s->faecher()->first()->id,
            'klasse' => $s->klassen()->first()->id,
            'raum' => $s->raeume()->first()->id,
            'unterricht' => $unterricht->id,
            'lehrkraft' => $s->lehrkraefte()->first()->id,
            'stundenplan' => $plan->id,
            'abwesenheit' => $abwesenheit->id,
            'vertretung' => $vertretung->id,
            'zugang' => $s->zugaenge()->where('rolle', 'sekretariat')->first()->id,
            'schueler' => $s->schueler()->first()->id,
            'fehlzeit' => $s->fehlzeiten()->first()->id,
            'note' => $s->noten()->first()->id,
        ];
    }

    /** @return array<int,array{0:string,1:string,2:string}> [Methode, URL, Aktion] aller Schul-Routen */
    private function schulRouten(array $ids): array
    {
        $routen = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/schulen/{schule}')) {
                continue;
            }
            $recht = collect($route->gatherMiddleware())->first(fn ($m) => is_string($m) && str_starts_with($m, 'recht:'));
            $url = '/'.preg_replace_callback('/\{(\w+)\}/', fn ($m) => $ids[$m[1]], $route->uri());
            $url .= str_contains($url, 'abrechnung') ? '?monat=2026-12' : (str_contains($url, 'vertretungsplan') ? '?datum=2026-12-07' : '');
            foreach (array_diff($route->methods(), ['HEAD']) as $methode) {
                $routen[] = [$methode, $url, substr($recht, 6)];
            }
        }

        return $routen;
    }

    public function test_jede_rolle_darf_genau_was_die_matrix_sagt(): void
    {
        $routen = $this->schulRouten($this->ids);
        $this->assertGreaterThan(30, count($routen));

        foreach (config('rechte.rollen') as $rolle) {
            $lehrkraftId = $rolle === 'lehrkraft' ? $this->ids['lehrkraft'] : null;
            foreach ($routen as [$methode, $url, $aktion]) {
                DB::beginTransaction();
                $antwort = $this->alsRolle($this->schule, $rolle, $lehrkraftId, "test-$rolle")->json($methode, $url, []);
                DB::rollBack();

                $erlaubt = in_array($rolle, config('rechte.aktionen')[$aktion], true);
                $status = $antwort->status();
                if ($erlaubt) {
                    $this->assertNotContains($status, [401, 404, 500], "$rolle sollte $methode $url dürfen, bekam $status.");
                    // Eine erlaubte Aktion darf höchstens an "eigene"-Regeln scheitern, nie an der Matrix.
                    if ($status === 403) {
                        $this->assertSame('lehrkraft', $rolle, "$rolle bekam 403 auf $methode $url.");
                    }
                } else {
                    $this->assertSame(403, $status, "$rolle darf $methode $url nicht, bekam aber $status.");
                }
            }
        }
    }

    public function test_schule_a_sieht_nie_daten_von_schule_b(): void
    {
        $andere = Schule::create(['name' => 'Andere Schule']);
        // Person mit allen Rollen an der anderen Schule versucht, auf die Demo-Schule zuzugreifen.
        foreach (config('rechte.rollen') as $rolle) {
            $andere->zugaenge()->create(['benutzername' => 'fremd', 'rolle' => $rolle]);
        }

        foreach ($this->schulRouten($this->ids) as [$methode, $url]) {
            DB::beginTransaction();
            $status = $this->als('fremd')->json($methode, $url, [])->status();
            DB::rollBack();
            $this->assertSame(404, $status, "Fremde Schule: $methode $url ergab $status statt 404.");
        }

        $this->als('fremd')->getJson('/api/schulen')->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Andere Schule');
    }

    public function test_datensaetze_anderer_schulen_ueber_die_eigene_schule_nicht_erreichbar(): void
    {
        $andere = Schule::create(['name' => 'Andere Schule']);
        $ids = $this->ids;
        $ids['schule'] = $andere->id;
        foreach (config('rechte.rollen') as $rolle) {
            $andere->zugaenge()->create(['benutzername' => 'fremd', 'rolle' => $rolle]);
        }

        // URLs der anderen Schule, aber mit Datensatz-IDs der Demo-Schule.
        foreach ($this->schulRouten($ids) as [$methode, $url]) {
            if (! preg_match('#/schulen/\d+/[a-z]+/\d+#', $url)) {
                continue;
            }
            DB::beginTransaction();
            $status = $this->als('fremd')->json($methode, $url, [])->status();
            DB::rollBack();
            $this->assertSame(404, $status, "$methode $url ergab $status statt 404.");
        }
    }

    public function test_schueler_api_nur_fuer_schueler(): void
    {
        $meRouten = collect(Route::getRoutes()->getRoutes())->map->uri()->filter(fn ($u) => str_starts_with($u, 'api/me/'))->values();
        $this->assertCount(4, $meRouten);

        // Alle anderen Rollen (und ein Schülerzugang ohne verknüpften Schüler) bekommen 403.
        foreach (config('rechte.rollen') as $rolle) {
            foreach ($meRouten as $uri) {
                $this->alsRolle($this->schule, $rolle, $rolle === 'lehrkraft' ? $this->ids['lehrkraft'] : null, "me-$rolle")
                    ->getJson('/'.$uri)->assertForbidden();
            }
        }
        foreach ($meRouten as $uri) {
            $this->als('schueler')->getJson('/'.$uri)->assertOk();
            $this->getJson('/'.$uri, ['Authorization' => ''])->assertUnauthorized();
        }
    }

    public function test_nur_betreiber_legen_schulen_an(): void
    {
        $this->alsRolle($this->schule, 'schuladmin')->postJson('/api/schulen', ['name' => 'Neu', 'schuladmin_benutzername' => 'x'])->assertForbidden();
        $this->als('bea', ['betreiber'])->postJson('/api/schulen', ['name' => 'Neue Schule', 'schuladmin_benutzername' => 'it-neu'])->assertCreated();
        $neu = Schule::where('name', 'Neue Schule')->first();
        $this->assertTrue($neu->zugaenge()->where('benutzername', 'it-neu')->where('rolle', 'schuladmin')->exists());
        // Betreiber sieht keine Schuldaten.
        $this->als('bea', ['betreiber'])->getJson("/api/schulen/{$this->schule->id}/lehrkraefte")->assertNotFound();
    }
}
