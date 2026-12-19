<?php

namespace App\Http\Middleware;

use App\Auth\Benutzer;
use App\Models\Schule;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Prüft die Rechtematrix (config/rechte.php): Hat die angemeldete Person an der Schule aus der URL
 * eine Rolle, die diese Aktion darf? Fremde Schulen ergeben 404, damit nicht einmal ihre Existenz verraten wird.
 */
class Recht
{
    public function handle(Request $request, Closure $next, string $aktion)
    {
        $erlaubt = config('rechte.aktionen')[$aktion] ?? null;
        if ($erlaubt === null) {
            throw new InvalidArgumentException("Unbekannte Aktion in der Rechtematrix: $aktion");
        }

        /** @var Benutzer $benutzer */
        $benutzer = $request->attributes->get(Benutzer::class);
        $schule = $request->route('schule');
        $schuleId = $schule instanceof Schule ? $schule->id : (int) $schule;

        $rollen = $benutzer->rollenAn($schuleId);
        if ($rollen->isEmpty()) {
            return response()->json(['message' => 'Nicht gefunden.'], 404);
        }
        if ($rollen->intersect($erlaubt)->isEmpty()) {
            return response()->json(['message' => 'Dafür fehlt dir die Berechtigung.'], 403);
        }

        return $next($request);
    }
}
