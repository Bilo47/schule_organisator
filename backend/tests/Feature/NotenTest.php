<?php

namespace Tests\Feature;

use App\Models\Schule;
use Database\Seeders\DemoSchuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Noten erfassen und freigeben (#111). */
class NotenTest extends TestCase
{
    use RefreshDatabase;

    public function test_lehrkraft_traegt_nur_im_eigenen_unterricht_ein_und_gibt_frei(): void
    {
        $this->seed(DemoSchuleSeeder::class);
        $s = Schule::first();
        $fi24a = $s->klassen()->where('name', 'FI24a')->first();
        $ma = $s->faecher()->where('kuerzel', 'MA')->first();
        $de = $s->faecher()->where('kuerzel', 'DE')->first();
        $emil = $s->schueler()->where('vorname', 'Emil')->first();
        $url = "/api/schulen/{$s->id}/klassen/{$fi24a->id}/noten";
        $note = ['schueler_id' => $emil->id, 'art' => 'test', 'bezeichnung' => 'Test 1', 'note' => 2, 'datum' => '2026-12-10'];

        // Demo-Lehrkraft (WEB) unterrichtet Mathe in FI24a, aber nicht Deutsch.
        $this->als('lehrkraft')->postJson($url, $note + ['fach_id' => $de->id])->assertForbidden();
        $this->als('lehrkraft')->postJson($url, ['note' => 7, 'fach_id' => $ma->id] + $note)->assertUnprocessable();
        $id = $this->als('lehrkraft')->postJson($url, $note + ['fach_id' => $ma->id])->assertCreated()
            ->assertJsonPath('freigegeben_am', null)->json('id');

        $this->als('lehrkraft')->putJson("/api/schulen/{$s->id}/noten/$id", ['freigegeben' => true])->assertOk();
        $this->assertNotNull($s->noten()->find($id)->freigegeben_am);

        // Noten anderer Lehrkräfte: nicht sichtbar, nicht änderbar.
        $fremdeNote = $s->noten()->where('bezeichnung', 'Test Schleifen')->first();
        $this->als('lehrkraft')->putJson("/api/schulen/{$s->id}/noten/{$fremdeNote->id}", ['note' => 6])->assertForbidden();
        $liste = $this->als('lehrkraft')->getJson($url)->assertOk()->json();
        $this->assertNotContains('Test Schleifen', array_column($liste, 'bezeichnung'));

        // Schulleitung sieht alle Noten der Klasse.
        $this->alsRolle($s, 'schulleitung');
        $this->getJson($url)->assertOk()->assertJsonCount(4);
    }
}
