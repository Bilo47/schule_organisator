# Prüfung der ersten Version (PR 72)

Testskripte des Prüfberichts vom 19.12.2026. **Nur auf diesem Branch, nicht mergen.**
Alle Skripte laufen gegen eine lokale Testinstanz (Laravel auf 127.0.0.1:8080, Solver auf localhost:8090), nie gegen echte Systeme.

| Datei | Zweck |
| --- | --- |
| `gen_plan.py` | erzeugt eine synthetische, lösbare Schule als Solver-Anfrage (`python3 gen_plan.py KLASSEN [SEKUNDEN] [TAGE] [STUNDEN] [RAUMFAKTOR]`) |
| `solve.sh` | schickt eine Anfrage an den Solver und misst Zeit und Ergebnis |
| `sicherheit.sh` | Sicherheits-Stichproben (Login, Mandantentrennung, Injection, CORS, Header) |
| `fairness.sh` | startet Pläne für mehrere Schulen gleichzeitig und misst, wann jeder fertig ist |
| `last.py` | einfacher Lastgenerator mit parallelen Nutzern |
| `ui_check.cjs` | klickt die Oberfläche durch, Bildschirmfotos und axe-core-Prüfung |
| `ui_flow.cjs` | Ablauf Vertretung und Löschen ohne Rückfrage |
