# Mitarbeiten

## Branch-Regeln

- `main` ist immer lauffähig. Niemand pusht direkt auf `main`.
- Jede Änderung kommt über einen eigenen Branch und einen Pull Request.
- Branch-Namen: `feature/<kurz-beschreibung>`, `fix/<kurz-beschreibung>`,
  `docs/<kurz-beschreibung>` (Claude nutzt `claude/<...>`).
- Ein Pull Request wird erst gemergt, wenn die CI grün ist und Bilal zugestimmt hat.
- Gemergt wird per **Squash**, damit `main` eine saubere Historie hat.
- Im PR mit `Closes #<nummer>` (GitHub versteht nur die englischen Schlüsselwörter) auf das GitHub-Issue verweisen.

## Was die CI prüft

| Prüfung                    | Wann              | Was passiert                                        |
|----------------------------|-------------------|-----------------------------------------------------|
| Backend                    | jeder PR          | Code-Stil (Pint), `composer audit`, Tests gegen PostgreSQL |
| Solver                     | jeder PR          | `./mvnw verify` mit Regel- und API-Tests             |
| Frontend                   | jeder PR          | Lint, Tests, Build                                  |
| Docker Compose             | jeder PR          | Compose-Datei ist gültig                            |
| Neue Abhängigkeiten        | jeder PR          | Blockiert Pakete mit bekannten hohen Sicherheitslücken |
| CodeQL                     | PR, main, montags | Statische Sicherheitsanalyse für Java und TypeScript (PHP kann CodeQL nicht) |
| Dependabot                 | wöchentlich       | Öffnet PRs für Updates von Composer, Maven, npm, Actions, Docker |

## Datenschutz

Im Repository und in Tests nur **erfundene** Daten. Keine echten Namen von Schülerinnen,
Schülern, Lehrkräften oder Betrieben, auch nicht in Screenshots oder Issues.

## Datenbank

Schemaänderungen nur über eine neue Laravel-Migration (`php artisan make:migration ...` im Ordner
`backend/`). Bestehende Migrationen werden nie nachträglich geändert, sobald sie auf `main` sind.
