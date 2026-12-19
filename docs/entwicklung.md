# Lokale Entwicklungsumgebung

## Voraussetzungen

- PHP 8.3 mit den Erweiterungen pdo_pgsql und redis, dazu Composer
- Java 21 (z. B. Eclipse Temurin), nur nötig, wenn du am Solver arbeitest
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
| Redis           | `localhost:6379`           | ohne Passwort                            | Cache und Warteschlange                |
| Keycloak        | http://localhost:8180      | Admin: `admin` / `admin`                 | Anmeldung und Rollen                   |
| Objektspeicher  | http://localhost:8333 (S3) | `entwicklung` / `entwicklung-geheim`     | Dateien, später Archiv                 |
| Mailpit         | http://localhost:8025      | ohne Anmeldung                           | Fängt alle E-Mails ab                  |
| Solver          | http://localhost:8090      | Token `SOLVER_TOKEN` (lokal: `nur-lokal-solver-token`) | Berechnet Stundenpläne    |

Alle Ports sind nur auf dem eigenen Rechner erreichbar (`127.0.0.1`). Alle Passwörter gelten **nur lokal**. Für Test- und Produktivsysteme werden eigene
Geheimnisse verwendet, die nie im Repository landen.

## Testnutzer (Keycloak-Realm `schulorganisator`)

Alle Nutzer sind erfunden, das Passwort ist jeweils `test`.

| Benutzer       | Rolle an der Demo-Schule | Sieht und darf                                              |
|----------------|--------------------------|-------------------------------------------------------------|
| `schuladmin`   | `schuladmin`             | Stammdaten und Zugänge der Schule pflegen                   |
| `schulleitung` | `schulleitung`           | alles lesen, Abwesenheiten melden                           |
| `planer`       | `stundenplaner`          | Stammdaten, Lehrkräfte, Pläne erstellen, Vertretungen regeln |
| `sekretariat`  | `sekretariat`            | lesen, Abwesenheiten melden                                 |
| `lehrkraft`    | `lehrkraft` (Lehrkraft WEB) | Pläne, nur sich selbst abwesend melden, Klassenbuch, eigene Abrechnung |
| `betreiber`    | – (Keycloak-Rolle `betreiber`) | legt Schulen an, sieht aber keine Schuldaten          |

Keycloak sagt nur, wer jemand ist. Welche Rolle jemand an welcher Schule hat, steht in der Tabelle
`zugaenge` (Demo-Daten: `php artisan db:seed`). Die Regeln stehen in `backend/config/rechte.php`;
der Test `RechteTest` prüft jede Route mit jeder Rolle. Gründe für Abwesenheiten werden bewusst
nicht gespeichert.

Der Realm wird beim ersten Start aus `infra/keycloak/schulorganisator-realm.json`
importiert. Nach Änderungen an der Datei: `down -v` und neu starten.

## Backend (Laravel)

```bash
cd backend
composer setup                        # einmalig: Pakete, .env, Schlüssel, Tabellen anlegen
php artisan db:seed                   # erfundene Demo-Schule mit 6 Klassen und 14 Lehrkräften
composer dev                          # startet auf http://localhost:8080
php artisan queue:work --queue=solver,default --timeout=180  # zweites Terminal: Planberechnung und E-Mails
php artisan test                      # alle Tests (lokal mit SQLite im Speicher)
vendor/bin/pint                       # Code-Stil korrigieren
```

Prüfen: http://localhost:8080/api/status. Alle Endpunkte: `php artisan route:list --path=api`.

Die Verbindungsdaten stehen in `backend/.env` (Vorlage: `.env.example`). Die E-Mails an die
Klassen-Verteiler landen lokal in Mailpit.

## Solver (Java)

Startet automatisch mit Docker Compose. Zum Arbeiten am Solver selbst:

```bash
cd solver
./mvnw spring-boot:run   # startet auf http://localhost:8090
./mvnw verify            # Tests der Planungsregeln und der API
```

Die Regeln stehen in `solver/src/main/java/de/schulorganisator/solver/domain/StundenplanRegeln.java`.
Harte Regeln: keine Doppelbelegung von Lehrkraft, Klasse oder Raum, Sperrzeiten einhalten.
Weiche Regeln: keine Freistunden für Klassen, ein Fach höchstens als Doppelstunde pro Tag, wenig
späte Stunden. Fächer mit Raumart (z. B. Sport → Sporthalle, Informatik → EDV-Raum) bekommen nur
passende Räume.

Schutz und Grenzen (`solver/src/main/resources/application.yml`, alles über Umgebungsvariablen):
`SOLVER_TOKEN` muss zu `backend/.env` passen, sonst gibt es 401. `SOLVER_MAX_PARALLEL` (Standard 2)
begrenzt gleichzeitige Rechnungen; weitere bekommen 503 und Laravel fragt nach 30 Sekunden erneut.
Die Suche endet nach `SOLVER_MAX_SCHRITTE` Schritten ohne Verbesserung, damit gleiche Eingaben auch
unter Last den gleichen Plan ergeben. `SOLVER_SEKUNDEN` (Standard 120) ist nur die Notbremse; greift
sie, meldet der Solver `zeitlimitErreicht`.

## Frontend

```bash
cd frontend
npm install
npm run dev     # http://localhost:5173, leitet /api an das Backend weiter
npm test
npm run lint
npm run build
```
