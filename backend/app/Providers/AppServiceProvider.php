<?php

namespace App\Providers;

use App\Auth\Benutzer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Routen-Parameter sind immer Zahlen. "abc" ergibt 404 statt eines Datenbankfehlers (#81).
        foreach (['schule', 'fach', 'klasse', 'raum', 'unterricht', 'lehrkraft', 'stundenplan',
            'abwesenheit', 'vertretung', 'zugang'] as $parameter) {
            Route::pattern($parameter, '[0-9]+');
        }

        // Allgemeines Limit pro Person bzw. IP (#81).
        RateLimiter::for('api', function (Request $request) {
            $benutzer = $request->attributes->get(Benutzer::class);

            return Limit::perMinute(120)->by($benutzer?->sub ?: $request->ip());
        });

        // Planberechnung ist teuer: höchstens 5 Starts pro Stunde und Schule (#78).
        RateLimiter::for('planerstellung', function (Request $request) {
            $schule = $request->route('schule');

            return Limit::perHour(5)->by('plan-'.(is_object($schule) ? $schule->id : $schule))
                ->response(fn () => response()->json(['message' => 'Zu viele Planberechnungen. Bitte später erneut versuchen.'], 429));
        });
    }
}
