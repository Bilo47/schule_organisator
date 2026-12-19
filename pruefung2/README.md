# Prüfskripte Gesamttest (Stand main 3eed1e6)

Nur auf diesem Branch, nicht mergen. Voraussetzung: lokale Umgebung läuft (Keycloak 8180, Backend 8080, Vite 5173, Mailpit 8025)
und ein Keycloak-Client `pruefung` mit Passwort-Login und Audience `backend` (nur lokal anlegen).

| Skript | Prüft |
|---|---|
| `ablauf.py` | Plan über Solver, Abwesenheit, Vertretung + Mails, Glocke, Mein Tag, Übersicht, Klassenbuch, Fehlzeiten, Noten-Freigabe, Schüler-App, Abrechnung |
| `rechte.py` | jede Route mit jeder Rolle gegen `config/rechte.php`, Tokens fälschen, Datenumfang je Rolle |
| `sicherheit.py` | zweite Schule, Löschen, Zugänge, CSV-Import, Eingaben, Header |
| `wettlauf.py` | gleichzeitige Vertretung, gleichzeitiger Import, Doppelklick Aktivieren |
| `last.py N M` | M Anfragen mit N gleichzeitig, eigene Absender-IP pro Thread |
| `oberflaeche.js` | echter Login je Rolle, alle Seiten am PC und Handy, Konsole, API-Fehler, Überlauf, Screenshots |

`API=http://localhost:8081/api` nutzt ein zweites Backend mit `CACHE_STORE=array` (ohne Rate-Limit, siehe Issue #130).
