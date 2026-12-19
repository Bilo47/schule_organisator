"""Gezielte Angriffe und Grenzfälle: fremde Schule, Datenlöschung, CSV-Import, Eingaben, Header."""
import datetime as dt
import requests
from api import API, befunde, pruefe, rufe

S = "/schulen/1"
print("== Zweite Schule (Mandantentrennung) ==")
r = rufe("betreiber", "POST", "/schulen", json={"name": "Zweite Schule", "schulnummer": "ZWEI-1", "schuladmin_benutzername": "sekretariat"})
pruefe(r.status_code == 201, "Betreiber legt Schule an", r.text)
s2 = r.json().get("id") or 2
r = rufe("betreiber", "GET", f"/schulen/{s2}/schueler")
pruefe(r.status_code == 404, "Betreiber sieht keine Schuldaten", str(r.status_code))
r = rufe("betreiber", "POST", "/schulen", json={"name": "Dritte", "schuladmin_benutzername": "<script>x</script>"})
pruefe(r.status_code == 422, "Schuladmin-Benutzername mit Sonderzeichen abgelehnt", f"{r.status_code} {r.text[:120]}")
# sekretariat ist an Schule 2 jetzt schuladmin: darf es dort Zugänge für Schule 1 Objekte verknüpfen?
r = rufe("sekretariat", "POST", f"/schulen/{s2}/zugaenge", json={"benutzername": "x1", "rolle": "lehrkraft", "lehrkraft_id": 3})
pruefe(r.status_code == 422, "Fremde Lehrkraft-ID in Zugang abgelehnt", f"{r.status_code} {r.text[:100]}")
r = rufe("sekretariat", "PUT", f"/schulen/{s2}/fehlzeiten/1", json={"entschuldigt": False})
pruefe(r.status_code == 404, "Fehlzeit der Schule 1 über Schule 2 nicht erreichbar", f"{r.status_code}")
r = rufe("sekretariat", "PUT", f"/schulen/{s2}/noten/1", json={"note": 6})
pruefe(r.status_code in (403, 404), "Note der Schule 1 über Schule 2 nicht änderbar", f"{r.status_code} {r.text[:100]}")
# Schuladmin an Schule 2 vergibt sich selbst eine Schülerrolle -> wirkt das an Schule 1?
r = rufe("planer", "GET", f"/schulen/{s2}")
pruefe(r.status_code == 404, "Planer von Schule 1 sieht Schule 2 nicht", str(r.status_code))

print("== Löschen mit abhängigen Daten ==")
r = rufe("schuladmin", "POST", S + "/klassen", json={"name": "TMP1", "benachrichtigung_email": None})
kid = r.json().get("id")
r = rufe("sekretariat", "POST", S + "/schueler", json={"klasse_id": kid, "vorname": "Test", "nachname": "Person"})
r = rufe("schuladmin", "DELETE", f"{S}/klassen/{kid}")
pruefe(r.status_code == 422, "Klasse mit Schülern löschen -> verständliche 422", f"{r.status_code} {r.text[:150]}")
# Fach mit Noten
noten = rufe("lehrkraft", "GET", S + "/klassen/1/noten").json()
if noten:
    fach_id = noten[0]["fach_id"]
    unter = [u for u in rufe("planer", "GET", S + "/unterrichte").json() if u["fach_id"] == fach_id]
    print("   Fach", fach_id, "hat", len(unter), "Unterrichte (Löschen daher schon geblockt)")

print("== Zugang zu Schüler einer anderen Klasse / doppelte Logins ==")
r = rufe("schuladmin", "POST", S + "/zugaenge", json={"benutzername": "lehrkraft", "rolle": "schueler", "schueler_id": 2})
print("   Lehrkraft-Login bekommt zusätzlich Schülerrolle:", r.status_code, r.text[:120])
if r.status_code == 201:
    me = rufe("lehrkraft", "GET", "/me/noten")
    pruefe(me.status_code != 200, "Ein Login ist nicht gleichzeitig Lehrkraft und Schüler", f"/me/noten -> {me.status_code}")
    zid = r.json()["id"]
    rufe("schuladmin", "DELETE", f"{S}/zugaenge/{zid}")

print("== CSV-Import ==")
csv = "Nachname;Vorname;Klasse;Kennung;Benutzername\nMuster;Max;FI24a;K1;max.m\n=HYPERLINK(\"http://x\");Eva;FI24a;K2;\n"
r = rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv, "probelauf": True})
pruefe(r.status_code == 422, "Formel-Zeile (=HYPERLINK) abgelehnt", f"{r.status_code} {r.text[:200]}")
csv = "Nachname;Vorname;Klasse;Kennung;Benutzername\nMuster;Max;FI24a;K1;planer\n"
r = rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv, "probelauf": True})
pruefe(r.status_code == 422, "Import verknüpft vorhandenen Verwaltungs-Login (planer) nicht als Schüler", f"{r.status_code} {r.text[:200]}")
csv = "Nachname;Vorname;Klasse\n" + "\n".join(f"Nachname{i};Vorname;FI24a" for i in range(3000))
import time
t = time.time(); r = rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv, "probelauf": True})
pruefe(r.status_code == 200, f"3000 Zeilen Probelauf in {time.time()-t:.1f} s", f"{r.status_code} {r.text[:120]}")
csv = "Nachname;Vorname;Klasse\nDoppelt;Anna;FI24a\nDoppelt;Anna;FI24a\n"
r = rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv, "probelauf": True})
print("   Gleiche Person doppelt ohne Kennung:", r.status_code, r.text[:200])
csv = "Nachname,Vorname,Klasse\n\"Müller, Jr.\",Hans,fi24a\n"
r = rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv, "probelauf": True})
pruefe(r.status_code == 200, "Komma-CSV mit Anführungszeichen und Klasse in Kleinschreibung", f"{r.status_code} {r.text[:200]}")
csv = "Nachname;Vorname;Klasse\r\nÖzdemir;Ayşe;FI24a\r\n".encode("cp1252", errors="replace").decode("latin-1")
r = rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv, "probelauf": True})
print("   Excel-Export in Windows-1252:", r.status_code, r.text[:200])

print("== Eingaben ==")
r = rufe("lehrkraft", "POST", S + "/klassen/1/klassenbuch", json={"datum": "2026-12-18", "stunde": 99, "thema": "x"})
pruefe(r.status_code == 422, "Stunde 99 abgelehnt", str(r.status_code))
r = rufe("lehrkraft", "POST", S + "/abwesenheiten", json={"lehrkraft_id": 3, "von": "2026-01-01", "bis": "2036-01-01"})
pruefe(r.status_code == 422, "Abwesenheit über 10 Jahre abgelehnt", f"{r.status_code}")
if r.status_code == 201:
    rufe("lehrkraft", "DELETE", f"{S}/abwesenheiten/{r.json()['id']}")
r = rufe("lehrkraft", "POST", S + "/abwesenheiten", json={"lehrkraft_id": 3, "von": "2026-12-21", "bis": "2026-12-21"})
r2 = rufe("lehrkraft", "POST", S + "/abwesenheiten", json={"lehrkraft_id": 3, "von": "2026-12-21", "bis": "2026-12-21"})
pruefe(r2.status_code == 422, "Doppelte Abwesenheit für denselben Tag abgelehnt", f"{r2.status_code}")
for x in (r, r2):
    if x.status_code == 201:
        rufe("lehrkraft", "DELETE", f"{S}/abwesenheiten/{x.json()['id']}")
r = rufe("planer", "GET", S + "/vertretungsplan", params={"datum": "2026-12-26"})
print("   Vertretungsplan an Samstag:", r.status_code, r.text[:80])
r = rufe("planer", "GET", S + "/abrechnung", params={"monat": "2026-13"})
pruefe(r.status_code == 422, "Monat 13 abgelehnt", str(r.status_code))

print("== HTTP-Header ==")
h = requests.get(API + "/status").headers
for k in ["X-Content-Type-Options", "X-Frame-Options", "Content-Security-Policy", "Referrer-Policy"]:
    print("  ", k, "=", h.get(k))
r = requests.get(API.replace("/api", "") + "/.env")
pruefe(r.status_code == 404 and "APP_KEY" not in r.text, ".env nicht abrufbar", str(r.status_code))
r = rufe("planer", "GET", S + "/stundenplaene/abc")
pruefe("exception" not in r.text, "Fehlerseite ohne Stacktrace", r.text[:150])
r = rufe("planer", "GET", S + "/schueler", params={"klasse_id": "1 OR 1=1"})
pruefe(r.status_code == 422, "klasse_id mit SQL abgelehnt", str(r.status_code))

print("\nBEFUNDE:", len(befunde))
for b in befunde:
    print(" -", b)
