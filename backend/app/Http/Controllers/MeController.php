<?php

namespace App\Http\Controllers;

use App\Auth\Benutzer;

/** Wer bin ich, an welchen Schulen, mit welchen Rollen? Die Oberfläche richtet sich danach. */
class MeController extends Controller
{
    public function __invoke(Benutzer $benutzer)
    {
        return [
            'benutzername' => $benutzer->benutzername,
            'name' => $benutzer->name,
            'betreiber' => $benutzer->istBetreiber(),
            'zugaenge' => $benutzer->zugaenge()->map(fn ($z) => [
                'schule_id' => $z->schule_id,
                'rolle' => $z->rolle,
                'lehrkraft_id' => $z->lehrkraft_id,
                'schueler_id' => $z->schueler_id,
            ])->values(),
        ];
    }
}
