<?php

namespace Tests\Feature;

use App\Models\Schule;
use App\Models\Stundenplan;
use Database\Seeders\DemoSchuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StundenplanTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_wird_beim_solver_berechnet_und_gespeichert(): void
    {
        $this->seed(DemoSchuleSeeder::class);
        $schule = Schule::first();
        $raum = $schule->raeume()->first();

        // Der Solver-Dienst wird simuliert: er verteilt alle Wochenstunden einfach der Reihe nach.
        Http::fake(['*/api/plan' => function (Request $request) use ($raum) {
            $zuordnungen = [];
            $slot = 0;
            foreach ($request['unterrichte'] as $u) {
                for ($i = 0; $i < $u['wochenstunden']; $i++) {
                    $zuordnungen[] = ['unterrichtId' => $u['id'], 'zeitslotId' => $request['zeitslots'][$slot++ % 40]['id'], 'raumId' => $raum->id];
                }
            }

            return Http::response(['machbar' => true, 'score' => '0hard/-5soft', 'harteVerstoesse' => 0,
                'weicheStrafpunkte' => 5, 'zuordnungen' => $zuordnungen]);
        }]);

        $this->alsRolle($schule, 'stundenplaner');
        $plan = $this->postJson("/api/schulen/{$schule->id}/stundenplaene")->assertAccepted()->json();

        Http::assertSent(fn (Request $r) => ! str_contains($r->url(), '/certs')
            && $r->hasHeader('Authorization', 'Bearer '.config('services.solver.token'))
            && collect($r['unterrichte'])->pluck('id')->all() === collect($r['unterrichte'])->pluck('id')->sort()->values()->all()
            && collect($r['raeume'])->contains(fn ($raum) => $raum['raumart'] === 'sporthalle')
            && count($r['zeitslots']) === 40
            && count($r['unterrichte']) === 58
            && collect($r['sperrzeiten'])->contains(['lehrkraftId' => $schule->lehrkraefte()->where('kuerzel', 'SCH')->value('id'), 'zeitslotId' => 101]));

        $this->getJson("/api/schulen/{$schule->id}/stundenplaene/{$plan['id']}")
            ->assertOk()
            ->assertJsonPath('status', 'fertig')
            ->assertJsonPath('aktiv', true)
            ->assertJsonPath('machbar', true)
            ->assertJsonCount(168, 'planstunden')
            ->assertJsonStructure(['planstunden' => [['tag', 'stunde', 'raum' => ['name'], 'unterricht' => ['klasse' => ['name'], 'fach' => ['kuerzel'], 'lehrkraft' => ['kuerzel']]]]]);
    }

    public function test_fehler_des_solvers_wird_am_plan_vermerkt(): void
    {
        $this->seed(DemoSchuleSeeder::class);
        $schule = Schule::first();
        Http::fake(['*/api/plan' => Http::response('kaputt', 500)]);

        $this->alsRolle($schule, 'stundenplaner');
        try {
            $this->postJson("/api/schulen/{$schule->id}/stundenplaene");
        } catch (\Throwable) {
            // Bei der synchronen Test-Warteschlange kommt die Exception bis hierher durch.
        }

        $plan = Stundenplan::first();
        $this->assertSame(Stundenplan::FEHLER, $plan->status);
        $this->assertStringContainsString('nicht erreichbar', $plan->fehlermeldung);
        // Keine technischen Details (URL, Statuscode) für die Schule.
        $this->assertStringNotContainsString('http', $plan->fehlermeldung);
    }

    public function test_unvollstaendiger_plan_wird_nicht_aktiv(): void
    {
        $this->seed(DemoSchuleSeeder::class);
        $schule = Schule::first();
        Http::fake(['*/api/plan' => Http::response(['machbar' => true, 'score' => '0hard/0soft', 'harteVerstoesse' => 0,
            'weicheStrafpunkte' => 0, 'zuordnungen' => [], 'regelverstoesse' => []])]);

        $this->alsRolle($schule, 'stundenplaner');
        $id = $this->postJson("/api/schulen/{$schule->id}/stundenplaene")->assertAccepted()->json('id');

        $plan = Stundenplan::find($id);
        $this->assertSame(Stundenplan::UNVOLLSTAENDIG, $plan->status);
        $this->assertSame(168, $plan->nicht_verplant);
        $this->assertFalse($plan->aktiv);
    }

    public function test_ausgelasteter_solver_wird_spaeter_erneut_gefragt(): void
    {
        $this->seed(DemoSchuleSeeder::class);
        $schule = Schule::first();
        Http::fake(['*/api/plan' => Http::response(['fehler' => 'belegt'], 503)]);

        $this->alsRolle($schule, 'stundenplaner');
        $id = $this->postJson("/api/schulen/{$schule->id}/stundenplaene")->assertAccepted()->json('id');

        $this->assertSame(Stundenplan::WARTET, Stundenplan::find($id)->status);
    }

    public function test_pro_schule_nur_eine_laufende_berechnung(): void
    {
        $this->seed(DemoSchuleSeeder::class);
        $schule = Schule::first();
        $schule->stundenplaene()->create(['status' => Stundenplan::RECHNET]);

        $this->alsRolle($schule, 'stundenplaner')->postJson("/api/schulen/{$schule->id}/stundenplaene")->assertUnprocessable();
    }

    public function test_ohne_stundentafel_kein_plan(): void
    {
        $schule = Schule::create(['name' => 'Leer']);
        $this->alsRolle($schule, 'stundenplaner')->postJson("/api/schulen/{$schule->id}/stundenplaene")->assertUnprocessable();
    }
}
