<?php

namespace Tests\Feature;

use App\Models\Schule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AnmeldungTest extends TestCase
{
    use RefreshDatabase;

    public function test_ohne_token_401(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $this->getJson('/api/schulen')->assertUnauthorized();
        $this->getJson("/api/schulen/{$schule->id}/lehrkraefte")->assertUnauthorized();
        $this->putJson("/api/schulen/{$schule->id}", ['name' => 'GEHACKT'])->assertUnauthorized();
        $this->assertSame('A', $schule->fresh()->name);
    }

    public function test_ungueltige_tokens_werden_abgelehnt(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $schule->zugaenge()->create(['benutzername' => 'anna', 'rolle' => 'schulleitung']);
        $url = "/api/schulen/{$schule->id}";

        $this->withToken($this->token('anna', aenderungen: ['exp' => time() - 10]))->getJson($url)->assertUnauthorized();
        $this->withToken($this->token('anna', aenderungen: ['iss' => 'https://fremd.example/realms/x']))->getJson($url)->assertUnauthorized();
        $this->withToken($this->token('anna', aenderungen: ['aud' => ['account']]))->getJson($url)->assertUnauthorized();
        $this->withToken('kein.gueltiges.token')->getJson($url)->assertUnauthorized();
        $this->withToken($this->token('anna'))->getJson($url)->assertOk();
    }

    public function test_status_ist_oeffentlich(): void
    {
        $this->getJson('/api/status')->assertOk();
    }

    public function test_jede_route_hat_anmeldung_und_eine_rechteregel(): void
    {
        $oeffentlich = ['api/status'];
        $ohneSchule = ['api/me', 'api/schulen'];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/') || in_array($uri, $oeffentlich, true)) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            $this->assertContains('anmeldung', $middleware, "Route $uri hat keine Anmeldung.");
            if (str_starts_with($uri, 'api/me/')) {
                // Schüler-API: eigene Middleware statt Rechtematrix.
                $this->assertContains('schueler', $middleware, "Route $uri ist nicht auf Schüler beschränkt.");
            } elseif (! in_array($uri, $ohneSchule, true)) {
                $rechte = array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, 'recht:'));
                $this->assertNotEmpty($rechte, "Route {$route->methods()[0]} $uri hat keine Rechteregel.");
                foreach ($rechte as $recht) {
                    $this->assertArrayHasKey(substr($recht, 6), config('rechte.aktionen'), "Unbekannte Aktion $recht an $uri.");
                }
            }
        }
    }

    public function test_me_zeigt_zugaenge(): void
    {
        $schule = Schule::create(['name' => 'A']);
        $this->alsRolle($schule, 'stundenplaner', benutzername: 'max')
            ->getJson('/api/me')->assertOk()
            ->assertJsonPath('benutzername', 'max')
            ->assertJsonPath('zugaenge.0.rolle', 'stundenplaner');
    }
}
