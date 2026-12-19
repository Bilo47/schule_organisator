# Schul-Organisator

Software für Schulen: Stundenpläne automatisch erstellen, Vertretungen planen,
Ausfall- und Zusatzstunden abrechnen, digitales Klassenbuch und automatische
Benachrichtigungen an Eltern und Ausbildungsbetriebe.

> Stand: erste komplette Version (0.1) mit Stammdaten, automatischer Planerstellung,
> Vertretungsplan mit Benachrichtigung, Abrechnung und Klassenbuch. Anmeldung über Keycloak
> mit Rollen pro Schule (moin.schule wird später in Keycloak angebunden).

## Aufbau

| Ordner      | Inhalt                                                                 |
|-------------|------------------------------------------------------------------------|
| `backend/`  | PHP 8.3, Laravel 13. Die eigentliche App mit REST-API unter `/api`     |
| `solver/`   | Java 21, Timefold. Eigener Dienst, der Stundenpläne berechnet         |
| `frontend/` | React mit TypeScript (Vite)                                            |
| `infra/`    | Docker Compose für die lokale Entwicklung (PostgreSQL, Redis, Keycloak, Objektspeicher, Mailpit) |
| `docs/`     | Entwickler-Dokumentation                                               |
| `.github/`  | CI, Sicherheits-Scans, Dependabot, PR-Vorlage                          |

So arbeiten die Teile zusammen: Das Frontend ruft nur das Laravel-Backend auf. Wenn eine Schule
"Plan automatisch erstellen" drückt, legt Laravel einen Auftrag in die Warteschlange, schickt
Stundentafel, Räume und Sperrzeiten als JSON an den Solver und speichert den fertigen Plan.
Der Solver kennt keine Nutzer und keine Datenbank, er rechnet nur, und nimmt nur Anfragen mit dem
gemeinsamen `SOLVER_TOKEN` an. Wer sich anmeldet, bekommt von Keycloak ein Token; was jemand an einer
Schule darf, steht in `backend/config/rechte.php`
([Rollenkonzept](https://claude.ai/artifact/1maT1TwMjtDbRBF3ZdoVt6)).
Warum diese Aufteilung: [Vergleich PHP, Java oder Mischung](https://claude.ai/artifact/Vj9Nrm1CuQNKsvQ53uHe8e).

## Schnellstart

Voraussetzungen: PHP 8.3 mit Composer, Java 21, Node.js 22, Docker.

```bash
docker compose -f infra/docker-compose.yml up -d   # Datenbank, Solver & Co. starten
cd backend && composer setup && php artisan db:seed  # einmalig: einrichten und Demo-Schule anlegen
cd backend && composer dev                         # Backend auf http://localhost:8080
cd backend && php artisan queue:work --queue=solver,default --timeout=180 # Warteschlange
cd frontend && npm install && npm run dev          # Frontend auf http://localhost:5173, Anmeldung z. B. planer / test
```

Details, Testnutzer und Ports: [docs/entwicklung.md](docs/entwicklung.md).
Wie Änderungen ins Projekt kommen: [CONTRIBUTING.md](CONTRIBUTING.md).
