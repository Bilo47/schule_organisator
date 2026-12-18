# Schul-Organisator

Software für Schulen: Stundenpläne automatisch erstellen, Vertretungen planen,
Ausfall- und Zusatzstunden abrechnen, digitales Klassenbuch und automatische
Benachrichtigungen an Eltern und Ausbildungsbetriebe.

> Stand: Phase 0 (Fundament). Fachliche Funktionen folgen ab Phase 1.

## Aufbau

| Ordner      | Inhalt                                                                 |
|-------------|------------------------------------------------------------------------|
| `backend/`  | Java 21, Spring Boot. Modularer Monolith mit REST-API, Flyway-Migrationen |
| `frontend/` | React mit TypeScript (Vite)                                            |
| `infra/`    | Docker Compose für die lokale Entwicklung (PostgreSQL, Redis, Keycloak, Objektspeicher, Mailpit) |
| `docs/`     | Entwickler-Dokumentation                                               |
| `.github/`  | CI, Sicherheits-Scans, Dependabot, PR-Vorlage                          |

Der Stundenplan-Solver (Timefold) kommt in Phase 2 als eigener Dienst dazu.

## Schnellstart

Voraussetzungen: Java 21, Node.js 22, Docker.

```bash
docker compose -f infra/docker-compose.yml up -d   # Datenbank & Co. starten
cd backend && ./mvnw spring-boot:run              # Backend auf http://localhost:8080
cd frontend && npm install && npm run dev         # Frontend auf http://localhost:5173
```

Details, Testnutzer und Ports: [docs/entwicklung.md](docs/entwicklung.md).
Wie Änderungen ins Projekt kommen: [CONTRIBUTING.md](CONTRIBUTING.md).
