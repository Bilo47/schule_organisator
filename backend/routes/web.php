<?php

use Illuminate\Support\Facades\Route;

// Die Oberfläche ist die React-App im Ordner frontend/. Das Backend liefert nur die API unter /api.
Route::get('/', fn () => response()->json(['app' => 'Schul-Organisator', 'api' => url('/api/status')]));
