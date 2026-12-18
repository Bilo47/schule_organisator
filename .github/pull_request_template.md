## Worum geht es?

<!-- Kurz beschreiben, was sich ändert und warum. -->

Schließt #

## Wie wurde getestet?

- [ ] `php artisan test` und `vendor/bin/pint --test` im Ordner `backend/`
- [ ] `./mvnw verify` im Ordner `solver/` (falls geändert)
- [ ] `npm test` und `npm run build` im Ordner `frontend/`
- [ ] Lokal mit Docker Compose ausprobiert (falls relevant)

## Checkliste

- [ ] Nur erfundene Testdaten, keine echten Schüler- oder Lehrerdaten
- [ ] Datenbankänderungen nur über eine neue Laravel-Migration (`php artisan make:migration`)
