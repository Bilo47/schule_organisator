<?php

use App\Http\Middleware\Anmeldung;
use App\Http\Middleware\NurSchueler;
use App\Http\Middleware\Recht;
use App\Http\Middleware\Sicherheitsheader;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'anmeldung' => Anmeldung::class,
            'recht' => Recht::class,
            'schueler' => NurSchueler::class,
        ]);
        $middleware->append(Sicherheitsheader::class);
        $middleware->api(append: [ThrottleRequests::class.':api']);
        // Erst anmelden, dann Datensätze aus der URL laden: so verrät eine 404 nichts an Unangemeldete.
        $middleware->prependToPriorityList(SubstituteBindings::class, Anmeldung::class);
        $middleware->appendToPriorityList(SubstituteBindings::class, Recht::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
