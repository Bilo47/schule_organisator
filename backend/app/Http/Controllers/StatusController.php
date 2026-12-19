<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/** Einfacher Endpunkt, mit dem das Frontend prüft, ob das Backend erreichbar ist. */
class StatusController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['status' => 'ok', 'version' => config('app.version')]);
    }
}
