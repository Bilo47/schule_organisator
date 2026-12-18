<?php

use App\Http\Controllers\AbrechnungController;
use App\Http\Controllers\AbwesenheitController;
use App\Http\Controllers\FachController;
use App\Http\Controllers\KlasseController;
use App\Http\Controllers\KlassenbuchController;
use App\Http\Controllers\LehrkraftController;
use App\Http\Controllers\RaumController;
use App\Http\Controllers\SchuleController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\StundenplanController;
use App\Http\Controllers\UnterrichtController;
use App\Http\Controllers\VertretungController;
use Illuminate\Support\Facades\Route;

Route::get('/status', StatusController::class);

Route::apiResource('schulen', SchuleController::class)->except('destroy')->parameters(['schulen' => 'schule']);

// Alles unterhalb einer Schule. scopeBindings() sorgt dafür, dass z. B. eine Lehrkraft
// nur über ihre eigene Schule erreichbar ist (Mandantentrennung).
Route::prefix('schulen/{schule}')->scopeBindings()->group(function () {
    Route::apiResource('faecher', FachController::class)->except('show')->parameters(['faecher' => 'fach']);
    Route::apiResource('lehrkraefte', LehrkraftController::class)->except('show')->parameters(['lehrkraefte' => 'lehrkraft']);
    Route::apiResource('klassen', KlasseController::class)->except('show')->parameters(['klassen' => 'klasse']);
    Route::apiResource('raeume', RaumController::class)->except('show')->parameters(['raeume' => 'raum']);
    Route::apiResource('unterrichte', UnterrichtController::class)->except('show')->parameters(['unterrichte' => 'unterricht']);

    Route::apiResource('stundenplaene', StundenplanController::class)->only(['index', 'store', 'show'])->parameters(['stundenplaene' => 'stundenplan']);
    Route::post('stundenplaene/{stundenplan}/aktivieren', [StundenplanController::class, 'aktivieren']);

    Route::apiResource('abwesenheiten', AbwesenheitController::class)->only(['index', 'store', 'destroy'])->parameters(['abwesenheiten' => 'abwesenheit']);
    Route::get('vertretungsplan', [VertretungController::class, 'bedarf']);
    Route::apiResource('vertretungen', VertretungController::class)->only(['store', 'destroy'])->parameters(['vertretungen' => 'vertretung']);

    Route::get('abrechnung', AbrechnungController::class);

    Route::get('klassen/{klasse}/klassenbuch', [KlassenbuchController::class, 'index']);
    Route::post('klassen/{klasse}/klassenbuch', [KlassenbuchController::class, 'store']);
});
