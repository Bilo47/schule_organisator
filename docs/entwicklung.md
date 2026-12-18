# Lokale Entwicklungsumgebung

## Voraussetzungen

- Java 21 (z. B. Eclipse Temurin)
- Node.js 22
- Docker Desktop oder Docker Engine mit Compose

## Dienste starten

```bash
docker compose -f infra/docker-compose.yml up -d
docker compose -f infra/docker-compose.yml ps      # Status ansehen
docker compose -f infra/docker-compose.yml down    # stoppen, Daten bleiben
docker compose -f infra/docker-compose.yml down -v # stoppen und alle lokalen Daten löschen
```

| Dienst          | Adresse                    | Zugang                                   | Wofür                                  |
|-----------------|----------------------------|------------------------------------------|----------------------------------------|
| PostgreSQL      | `localhost:5432`           | `schulorganisator` / `schulorganisator`  | Hauptdatenbank                         |
| Redis           | `localhost:6379`           | ohne Passwort                            | Cache, später Warteschlange für den Solver |
| Keycloak        | http://localhost:8180      | Admin: `admin` / `admin`                 | Anmeldung und Rollen                   |
| Objektspeicher  | http://localhost:8333 (S3) | `entwicklung` / `entwicklung-geheim`     | Dateien, später Archiv                 |
| Mailpit         | http://localhost:8025      | ohne Anmeldung                           | Fängt alle E-Mails ab                  |

Alle Passwörter gelten **nur lokal**. Für Test- und Produktivsysteme werden eigene
Geheimnisse verwendet, die nie im Repository landen.

## Testnutzer (Keycloak-Realm `schulorganisator`)

Alle Nutzer sind erfunden, das Passwort ist jeweils `test`.

| Benutzer       | Name            | Rolle           |
|----------------|-----------------|-----------------|
| `schulleitung` | Erika Musterfrau | `schulleitung`  |
| `planer`       | Max Mustermann   | `stundenplaner` |
| `lehrkraft`    | Lena Beispiel    | `lehrkraft`     |
| `sekretariat`  | Paul Platzhalter | `sekretariat`   |

Der Realm wird beim ersten Start aus `infra/keycloak/schulorganisator-realm.json`
importiert. Nach Änderungen an der Datei: `down -v` und neu starten.

## Backend

```bash
cd backend
./mvnw spring-boot:run   # startet auf http://localhost:8080, Flyway legt die Tabellen an
./mvnw verify            # alle Tests (Integrationstests brauchen Docker)
```

Prüfen: http://localhost:8080/api/status und http://localhost:8080/actuator/health

Die Datenbankverbindung lässt sich über `DB_URL`, `DB_USER` und `DB_PASSWORD` ändern.

## Frontend

```bash
cd frontend
npm install
npm run dev     # http://localhost:5173, leitet /api an das Backend weiter
npm test
npm run lint
npm run build
```
