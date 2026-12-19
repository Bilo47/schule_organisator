<?php

use App\Http\Controllers\AbrechnungController;
use App\Http\Controllers\AbwesenheitController;
use App\Http\Controllers\BenachrichtigungController;
use App\Http\Controllers\FachController;
use App\Http\Controllers\FehlzeitController;
use App\Http\Controllers\KlasseController;
use App\Http\Controllers\KlassenbuchController;
use App\Http\Controllers\LehrkraftController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\MeinTagController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\RaumController;
use App\Http\Controllers\SchuelerAppController;
use App\Http\Controllers\SchuelerController;
use App\Http\Controllers\SchuelerImportController;
use App\Http\Controllers\SchuleController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\StundenplanController;
use App\Http\Controllers\UebersichtController;
use App\Http\Controllers\UnterrichtController;
use App\Http\Controllers\VertretungController;
use App\Http\Controllers\ZugangController;
use Illuminate\Support\Facades\Route;

// Öffentlich: nur der Status, damit das Frontend die Erreichbarkeit prüfen kann.
Route::get('/status', StatusController::class)->name('status');

// Alles andere nur mit gültigem Keycloak-Token (Middleware "anmeldung").
Route::middleware('anmeldung')->group(function () {
    Route::get('/me', MeController::class)->name('me');

    // Schüler-App (#107): nur eigene Daten, die Person kommt aus dem Token. Kein Zugriff auf Schul-Routen.
    Route::prefix('me')->middleware('schueler')->name('me.')->group(function () {
        Route::get('stundenplan', [SchuelerAppController::class, 'stundenplan'])->name('stundenplan');
        Route::get('vertretungen', [SchuelerAppController::class, 'vertretungen'])->name('vertretungen');
        Route::get('fehlzeiten', [SchuelerAppController::class, 'fehlzeiten'])->name('fehlzeiten');
        Route::get('noten', [SchuelerAppController::class, 'noten'])->name('noten');
        Route::get('hausaufgaben', [SchuelerAppController::class, 'hausaufgaben'])->name('hausaufgaben');
    });

    // Liste der eigenen Schulen; anlegen dürfen nur Betreiber (Prüfung im Controller).
    Route::get('schulen', [SchuleController::class, 'index'])->name('schulen.index');
    Route::post('schulen', [SchuleController::class, 'store'])->name('schulen.store');

    // Alles unterhalb einer Schule: "recht:<aktion>" prüft Rolle und Schule (config/rechte.php),
    // scopeBindings() sorgt dafür, dass Datensätze nur über ihre eigene Schule erreichbar sind.
    Route::prefix('schulen/{schule}')->scopeBindings()->group(function () {
        Route::get('/', [SchuleController::class, 'show'])->middleware('recht:schule.lesen')->name('schulen.show');
        Route::put('/', [SchuleController::class, 'update'])->middleware('recht:schule.aendern')->name('schulen.update');

        Route::get('zugaenge', [ZugangController::class, 'index'])->middleware('recht:zugaenge.lesen')->name('zugaenge.index');
        Route::post('zugaenge', [ZugangController::class, 'store'])->middleware('recht:zugaenge.aendern')->name('zugaenge.store');
        Route::delete('zugaenge/{zugang}', [ZugangController::class, 'destroy'])->middleware('recht:zugaenge.aendern')->name('zugaenge.destroy');

        foreach ([
            'faecher' => [FachController::class, 'fach', 'stammdaten'],
            'klassen' => [KlasseController::class, 'klasse', 'stammdaten'],
            'raeume' => [RaumController::class, 'raum', 'stammdaten'],
            'unterrichte' => [UnterrichtController::class, 'unterricht', 'stammdaten'],
            'lehrkraefte' => [LehrkraftController::class, 'lehrkraft', 'lehrkraefte'],
            'schueler' => [SchuelerController::class, 'schueler', 'schueler'],
        ] as $pfad => [$controller, $parameter, $bereich]) {
            Route::get($pfad, [$controller, 'index'])->middleware("recht:$bereich.lesen")->name("$pfad.index");
            Route::post($pfad, [$controller, 'store'])->middleware("recht:$bereich.aendern")->name("$pfad.store");
            Route::put("$pfad/{{$parameter}}", [$controller, 'update'])->middleware("recht:$bereich.aendern")->name("$pfad.update");
            Route::delete("$pfad/{{$parameter}}", [$controller, 'destroy'])->middleware("recht:$bereich.aendern")->name("$pfad.destroy");
        }

        Route::post('schueler-import', SchuelerImportController::class)->middleware('recht:schueler.aendern')->name('schueler.import');

        Route::get('stundenplaene', [StundenplanController::class, 'index'])->middleware('recht:stundenplan.lesen')->name('stundenplaene.index');
        Route::get('stundenplaene/{stundenplan}', [StundenplanController::class, 'show'])->middleware('recht:stundenplan.lesen')->name('stundenplaene.show');
        Route::post('stundenplaene', [StundenplanController::class, 'store'])
            ->middleware(['recht:stundenplan.erstellen', 'throttle:planerstellung'])->name('stundenplaene.store');
        Route::post('stundenplaene/{stundenplan}/aktivieren', [StundenplanController::class, 'aktivieren'])
            ->middleware('recht:stundenplan.erstellen')->name('stundenplaene.aktivieren');

        Route::get('abwesenheiten', [AbwesenheitController::class, 'index'])->middleware('recht:abwesenheit.lesen')->name('abwesenheiten.index');
        Route::post('abwesenheiten', [AbwesenheitController::class, 'store'])->middleware('recht:abwesenheit.melden')->name('abwesenheiten.store');
        Route::delete('abwesenheiten/{abwesenheit}', [AbwesenheitController::class, 'destroy'])->middleware('recht:abwesenheit.melden')->name('abwesenheiten.destroy');

        Route::get('vertretungsplan', [VertretungController::class, 'bedarf'])->middleware('recht:vertretung.lesen')->name('vertretungsplan');
        Route::post('vertretungen', [VertretungController::class, 'store'])->middleware('recht:vertretung.aendern')->name('vertretungen.store');
        Route::delete('vertretungen/{vertretung}', [VertretungController::class, 'destroy'])->middleware('recht:vertretung.aendern')->name('vertretungen.destroy');

        Route::get('abrechnung', AbrechnungController::class)->middleware('recht:abrechnung.lesen')->name('abrechnung');

        Route::get('klassen/{klasse}/klassenbuch', [KlassenbuchController::class, 'index'])->middleware('recht:klassenbuch.lesen')->name('klassenbuch.index');
        Route::post('klassen/{klasse}/klassenbuch', [KlassenbuchController::class, 'store'])->middleware('recht:klassenbuch.aendern')->name('klassenbuch.store');

        // Startseiten: Übersicht für die Verwaltung, "Mein Tag" für Lehrkräfte.
        Route::get('uebersicht', UebersichtController::class)->middleware('recht:uebersicht.lesen')->name('uebersicht');
        Route::get('mein-tag', MeinTagController::class)->middleware('recht:meintag.lesen')->name('mein-tag');

        // In-App-Benachrichtigungen (Glocke): jede Person nur ihre eigenen.
        Route::get('benachrichtigungen', [BenachrichtigungController::class, 'index'])->middleware('recht:benachrichtigungen.lesen')->name('benachrichtigungen.index');
        Route::post('benachrichtigungen/gelesen', [BenachrichtigungController::class, 'gelesen'])->middleware('recht:benachrichtigungen.lesen')->name('benachrichtigungen.gelesen');
        Route::get('klassen/{klasse}/fehlzeiten', [FehlzeitController::class, 'index'])->middleware('recht:fehlzeiten.lesen')->name('fehlzeiten.index');
        Route::put('fehlzeiten/{fehlzeit}', [FehlzeitController::class, 'update'])->middleware('recht:fehlzeiten.aendern')->name('fehlzeiten.update');

        Route::get('klassen/{klasse}/noten', [NoteController::class, 'index'])->middleware('recht:noten.lesen')->name('noten.index');
        Route::post('klassen/{klasse}/noten', [NoteController::class, 'store'])->middleware('recht:noten.aendern')->name('noten.store');
        Route::put('noten/{note}', [NoteController::class, 'update'])->middleware('recht:noten.aendern')->name('noten.update');
        Route::delete('noten/{note}', [NoteController::class, 'destroy'])->middleware('recht:noten.aendern')->name('noten.destroy');
    });
});
