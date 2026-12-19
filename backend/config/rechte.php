<?php

/*
 * Rechtematrix aus dem Rollenkonzept (#98). Jede API-Route nennt eine dieser Aktionen
 * (Middleware "recht:<aktion>"). Ein Test schlägt fehl, wenn eine Route keine Aktion hat.
 *
 * Rollen pro Schule: schuladmin, schulleitung, stundenplaner, sekretariat, lehrkraft.
 * "Eigene" Einschränkungen (z. B. Lehrkraft nur eigene Abwesenheit) prüfen die Controller.
 */

$verwaltung = ['schuladmin', 'schulleitung', 'stundenplaner', 'sekretariat'];

return [
    'rollen' => ['schuladmin', 'schulleitung', 'stundenplaner', 'sekretariat', 'lehrkraft'],

    'aktionen' => [
        'schule.lesen' => [...$verwaltung, 'lehrkraft'],
        'schule.aendern' => ['schuladmin'],

        'zugaenge.lesen' => ['schuladmin', 'schulleitung'],
        'zugaenge.aendern' => ['schuladmin'],

        'stammdaten.lesen' => [...$verwaltung, 'lehrkraft'],
        'stammdaten.aendern' => ['schuladmin', 'stundenplaner'],

        'lehrkraefte.lesen' => $verwaltung,
        'lehrkraefte.aendern' => ['stundenplaner'],

        'stundenplan.lesen' => [...$verwaltung, 'lehrkraft'],
        'stundenplan.erstellen' => ['stundenplaner'],

        'abwesenheit.lesen' => [...$verwaltung, 'lehrkraft'],
        'abwesenheit.melden' => ['schulleitung', 'stundenplaner', 'sekretariat', 'lehrkraft'],

        'vertretung.lesen' => [...$verwaltung, 'lehrkraft'],
        'vertretung.aendern' => ['stundenplaner'],

        'abrechnung.lesen' => ['schulleitung', 'stundenplaner', 'sekretariat', 'lehrkraft'],

        'klassenbuch.lesen' => ['schulleitung', 'lehrkraft'],
        'klassenbuch.aendern' => ['lehrkraft'],

        // Startseiten und Glocke
        'uebersicht.lesen' => $verwaltung,
        'meintag.lesen' => ['lehrkraft'],
        'benachrichtigungen.lesen' => [...$verwaltung, 'lehrkraft'],
    ],
];
