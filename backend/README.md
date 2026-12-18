# Backend (Laravel)

REST-API des Schul-Organisators unter `/api`: Stammdaten, Stundenpläne, Vertretung,
Benachrichtigungen, Abrechnung und Klassenbuch. Die Stundenpläne selbst berechnet der
Java-Dienst im Ordner [`../solver`](../solver).

Einrichtung, Befehle und Ports: [../docs/entwicklung.md](../docs/entwicklung.md).
Übersicht über alle Endpunkte: `php artisan route:list --path=api`.

## Aufbau

| Ordner | Inhalt |
|---|---|
| `app/Models` | Datenmodell: Schule, Lehrkraft, Fach, Klasse, Raum, Unterricht, Stundenplan, Planstunde, Abwesenheit, Vertretung, KlassenbuchEintrag |
| `app/Http/Controllers` | Ein Controller je Bereich |
| `app/Services/SolverClient.php` | Spricht mit dem Solver-Dienst |
| `app/Services/VertretungsPlaner.php` | Findet zu vertretende Stunden und schlägt freie Lehrkräfte vor |
| `app/Jobs/StundenplanBerechnen.php` | Berechnet einen Plan im Hintergrund (Warteschlange) |
| `app/Notifications/VertretungMitteilung.php` | E-Mail an den Verteiler einer Klasse bei Vertretung oder Ausfall |
| `database/seeders/DemoSchuleSeeder.php` | Erfundene Demo-Schule mit 6 Klassen und 14 Lehrkräften |
| `tests/Feature` | Tests für alle Bereiche, inklusive Mandantentrennung |
