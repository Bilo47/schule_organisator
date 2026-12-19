#!/bin/bash
# Sicherheits-Stichproben gegen eine lokale Instanz (http://127.0.0.1:8080). Nur gegen Testsysteme ausführen!
B=http://127.0.0.1:8080/api
J=(-s -H 'Accept: application/json' -H 'Content-Type: application/json')
echo "== 1. Ohne Login: alle Schulen auflisten"; curl "${J[@]}" $B/schulen | head -c 200; echo
echo "== 2. Ohne Login: Lehrkräfte (Namen, E-Mails) von Schule 1"; curl "${J[@]}" $B/schulen/1/lehrkraefte | head -c 250; echo
echo "== 3. Fremde Schule anlegen (Angreifer)"; curl "${J[@]}" -X POST $B/schulen -d '{"name":"Angreifer-Schule","tage_pro_woche":5,"stunden_pro_tag":8}' | head -c 150; echo
echo "== 4. Angreifer ändert Schule 1 (Name)"; curl "${J[@]}" -X PUT $B/schulen/1 -d '{"name":"GEHACKT","tage_pro_woche":5,"stunden_pro_tag":8}' | head -c 150; echo
curl "${J[@]}" -X PUT $B/schulen/1 -d '{"name":"Demo-Berufsschule Musterstadt","tage_pro_woche":5,"stunden_pro_tag":8}' >/dev/null
echo "== 5. Klassenbuch-Eintrag mit Fehlenden (personenbezogen) schreiben und ohne Login lesen"
curl "${J[@]}" -X POST $B/schulen/1/klassen/1/klassenbuch -d '{"datum":"2026-12-14","stunde":1,"thema":"Test","fehlende":"Max Muster (krank, Attest)"}' >/dev/null
curl "${J[@]}" $B/schulen/1/klassen/1/klassenbuch | head -c 250; echo
echo "== 6. Scoping: Lehrkraft 1 (Schule 1) über Schule 2 ansprechen -> erwartet 404"
curl "${J[@]}" -o /dev/null -w '%{http_code}\n' -X DELETE $B/schulen/2/lehrkraefte/1
echo "== 7. Fremde Fach-ID in Lehrkraft von Schule 2 -> erwartet 422"
curl "${J[@]}" -o /dev/null -w '%{http_code}\n' -X POST $B/schulen/2/lehrkraefte -d '{"kuerzel":"X","vorname":"a","nachname":"b","fach_ids":[1]}'
echo "== 8. CORS: beliebige fremde Webseite darf lesen"; curl -s -I -H 'Origin: https://boese.example' $B/schulen | grep -i access-control
echo "== 9. Injection-Versuche in Filtern"
curl "${J[@]}" -o /dev/null -w 'datum: %{http_code}\n' "$B/schulen/1/abwesenheiten?datum=2026-01-01%27%20OR%201%3D1--"
curl "${J[@]}" -o /dev/null -w 'monat: %{http_code}\n' "$B/schulen/1/abrechnung?monat=2026-12%27--"
echo "== 10. Fehlerseite mit APP_DEBUG=true (Stacktrace?)"; curl "${J[@]}" -X DELETE $B/schulen/1/raeume/abc -o /dev/null -w '%{http_code}\n'
echo "== 11. Sicherheits-Header"; curl -s -I $B/status | grep -iE 'x-frame|content-security|strict-transport|x-content-type|x-powered' || echo "(keine)"
echo "== 12. Solver-Dienst direkt erreichbar ohne Login"; curl -s localhost:8090/api/status; echo
