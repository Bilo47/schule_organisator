"""Funktionsprüfung der Abläufe mit echten Tokens: Plan, Vertretung + Mail, Klassenbuch, Noten, Schüler-App, Glocke."""
import datetime as dt
import time

import requests

from api import befunde, pruefe, rufe

S = "/schulen/1"
heute = dt.date.today()


def naechster(wochentag: int, ab: dt.date = heute) -> dt.date:
    d = ab + dt.timedelta(days=1)
    while d.isoweekday() != wochentag:
        d += dt.timedelta(days=1)
    return d


print("== Planerstellung über den Solver ==")
r = rufe("planer", "POST", S + "/stundenplaene")
pruefe(r.status_code == 202, "Plan starten (planer) -> 202", r.text)
plan_id = r.json().get("id")
r2 = rufe("planer", "POST", S + "/stundenplaene")
pruefe(r2.status_code == 422, "Zweiter Start während Rechnung -> 422", r2.text)
t0 = time.time()
status = None
while time.time() - t0 < 200:
    status = rufe("planer", "GET", f"{S}/stundenplaene/{plan_id}").json()
    if status["status"] in ("fertig", "fehler"):
        break
    time.sleep(2)
dauer = time.time() - t0
pruefe(status["status"] == "fertig", f"Plan fertig in {dauer:.0f} s", str({k: v for k, v in status.items() if k != 'planstunden'}))
print("   Kennzahlen:", {k: v for k, v in status.items() if k not in ("planstunden",)})
ps = status.get("planstunden", [])
# harte Konflikte selbst nachzählen
from collections import Counter
for schluessel, name in [(lambda p: (p["tag"], p["stunde"], p["unterricht"]["lehrkraft"]["id"]), "Lehrkraft"),
                         (lambda p: (p["tag"], p["stunde"], p["unterricht"]["klasse"]["id"]), "Klasse"),
                         (lambda p: (p["tag"], p["stunde"], (p.get("raum") or {}).get("id")), "Raum")]:
    doppelt = [k for k, n in Counter(map(schluessel, ps)).items() if n > 1 and k[2] is not None]
    pruefe(not doppelt, f"Keine Doppelbelegung {name}", str(doppelt[:5]))
ohne_raum = [p["id"] for p in ps if not p.get("raum")]
pruefe(not ohne_raum, "Jede Stunde hat einen Raum", f"{len(ohne_raum)} Stunden ohne Raum")
if not status.get("aktiv"):
    r = rufe("planer", "POST", f"{S}/stundenplaene/{plan_id}/aktivieren")
else:
    r = rufe("planer", "GET", f"{S}/stundenplaene/{plan_id}")
pruefe(r.status_code == 200 and r.json().get("aktiv"), "Plan aktivieren", r.text)

print("== Abwesenheit, Vertretung, Mail, Glocke ==")
lk_id = 3  # Lehrkraft-Login "lehrkraft"
meine = [p for p in ps if p["unterricht"]["lehrkraft"]["id"] == lk_id]
tag = meine[0]["tag"] if meine else 1
datum = naechster(tag)
r = rufe("lehrkraft", "POST", S + "/abwesenheiten", json={"lehrkraft_id": lk_id, "von": str(datum), "bis": str(datum)})
pruefe(r.status_code == 201, "Lehrkraft meldet sich selbst abwesend", r.text)
abw_id = r.json().get("id")
r = rufe("lehrkraft", "POST", S + "/abwesenheiten", json={"lehrkraft_id": 4, "von": str(datum), "bis": str(datum)})
pruefe(r.status_code == 403, "Lehrkraft kann andere nicht abwesend melden", r.text)
glocke = rufe("planer", "GET", S + "/benachrichtigungen").json()
pruefe(glocke["ungelesen"] >= 1 and "abwesend" in glocke["eintraege"][0]["titel"], "Planer bekommt Glocke 'abwesend'", str(glocke)[:300])
pruefe(not any(w in str(glocke).lower() for w in ("krank", "grund")), "Glocke ohne Grund", str(glocke)[:200])

bedarf = rufe("planer", "GET", S + "/vertretungsplan", params={"datum": str(datum)}).json()
print("   Bedarf:", str(bedarf)[:400])
stunden = bedarf if isinstance(bedarf, list) else bedarf.get("stunden", bedarf.get("bedarf", []))
pruefe(len(stunden) == len([p for p in meine if p["tag"] == tag]), "Vertretungsbedarf = Stunden der Lehrkraft an dem Tag", f"{len(stunden)} vs {len([p for p in meine if p['tag']==tag])}")
requests.delete("http://localhost:8025/api/v1/messages")
erste = stunden[0]
vorschlag = (erste.get("vorschlaege") or [{}])[0]
r = rufe("planer", "POST", S + "/vertretungen", json={"planstunde_id": erste["planstunde"]["id"], "datum": str(datum), "art": "vertretung",
                                                     "vertretung_lehrkraft_id": vorschlag.get("lehrkraft_id")})
pruefe(r.status_code == 201, "Vertretung eintragen (Vorschlag 1)", r.text)
vert_id = r.json().get("id")
r = rufe("planer", "POST", S + "/vertretungen", json={"planstunde_id": erste["planstunde"]["id"], "datum": str(datum), "art": "ausfall"})
pruefe(r.status_code == 422, "Zweite Regelung derselben Stunde -> 422", r.text)
if len(stunden) > 1:
    r = rufe("planer", "POST", S + "/vertretungen", json={"planstunde_id": stunden[1]["planstunde"]["id"], "datum": str(datum), "art": "ausfall",
                                                         "bemerkung": "[Hier klicken](https://boese.example) <b>x</b>"})
    pruefe(r.status_code == 201, "Ausfall eintragen mit Markdown-Bemerkung", r.text)
# Belegte Lehrkraft als Vertretung
belegt = next((p["unterricht"]["lehrkraft"]["id"] for p in ps if p["tag"] == tag and p["stunde"] == erste["planstunde"]["stunde"] and p["unterricht"]["lehrkraft"]["id"] != lk_id), None)
if belegt and len(stunden) > 2:
    r = rufe("planer", "POST", S + "/vertretungen", json={"planstunde_id": stunden[2]["planstunde"]["id"], "datum": str(datum), "art": "vertretung", "vertretung_lehrkraft_id": belegt})
    print("   belegte LK als Vertretung:", r.status_code)
time.sleep(4)
mails = requests.get("http://localhost:8025/api/v1/messages").json()
pruefe(mails["total"] >= 1, f"Mails an Klassenverteiler verschickt ({mails['total']})", str(mails)[:200])
for m in mails["messages"][:3]:
    text = requests.get(f"http://localhost:8025/api/v1/message/{m['ID']}").json()
    html = text.get("HTML", "")
    print("   Mail:", m["Subject"], "->", [t["Address"] for t in m["To"]])
    pruefe("boese.example" not in html, "Keine Bemerkung/Link in der Mail", "")
    pruefe("krank" not in html.lower(), "Mail ohne Grund", "")

print("== Mein Tag / Übersicht ==")
r = rufe("lehrkraft", "GET", S + "/mein-tag", params={"datum": str(datum)})
pruefe(r.status_code == 200, "Mein Tag (lehrkraft)", r.text)
print("   ", str(r.json())[:400])
for u in ["schuladmin", "schulleitung", "planer", "sekretariat"]:
    r = rufe(u, "GET", S + "/uebersicht")
    pruefe(r.status_code == 200, f"Übersicht ({u})", r.text)
print("   ", str(rufe("schulleitung", "GET", S + "/uebersicht").json())[:600])

print("== Klassenbuch, Anwesenheit, Fehlzeiten ==")
schueler = rufe("lehrkraft", "GET", S + "/schueler", params={"klasse_id": 1}).json()
pruefe(len(schueler) > 0, f"Schülerliste FI24a für Lehrkraft ({len(schueler)})", "")
lara = next(s for s in schueler if s["vorname"] == "Lara")
r = rufe("lehrkraft", "POST", S + "/klassen/1/klassenbuch", json={"datum": str(heute), "stunde": 1, "thema": "Netzwerke <script>alert(1)</script>",
                                                                 "hausaufgaben": "S. 12 Nr. 3", "fehlende_schueler": [lara["id"]]})
pruefe(r.status_code == 201, "Klassenbuch-Eintrag mit fehlender Schülerin", r.text)
r = rufe("lehrkraft", "POST", S + "/klassen/1/klassenbuch", json={"datum": "2031-01-01", "stunde": 1, "thema": "Zukunft"})
pruefe(r.status_code == 422, "Klassenbuch in ferner Zukunft abgelehnt", f"{r.status_code} {r.text[:100]}")
fz = rufe("lehrkraft", "GET", S + "/klassen/1/fehlzeiten").json()
pruefe(any(f["schueler_id"] == lara["id"] for f in fz), "Fehlzeit steht in der Liste", str(fz)[:200])
fid = fz[0]["id"]
r = rufe("lehrkraft", "PUT", f"{S}/fehlzeiten/{fid}", json={"entschuldigt": True})
pruefe(r.status_code == 200, "Fehlzeit entschuldigen", r.text)

print("== Noten und Freigabe ==")
uts = rufe("lehrkraft", "GET", S + "/unterrichte").json()
meine_u = [u for u in uts if u["lehrkraft_id"] == lk_id and u["klasse_id"] == 1]
fremd_u = [u for u in uts if u["lehrkraft_id"] != lk_id and u["klasse_id"] == 1]
if meine_u:
    fach = meine_u[0]["fach_id"]
    r = rufe("lehrkraft", "POST", S + "/klassen/1/noten", json={"schueler_id": lara["id"], "fach_id": fach, "art": "klassenarbeit",
                                                               "bezeichnung": "KA 1", "note": 2, "datum": str(heute), "freigegeben": False})
    pruefe(r.status_code == 201, "Note eintragen (nicht freigegeben)", r.text)
    nid = r.json().get("id")
    n = rufe("schueler", "GET", "/me/noten").json()
    pruefe(all(x["bezeichnung"] != "KA 1" for x in n), "Schüler sieht unfreigegebene Note nicht", str(n))
    r = rufe("lehrkraft", "PUT", f"{S}/noten/{nid}", json={"freigegeben": True})
    pruefe(r.status_code == 200, "Note freigeben", r.text)
    n = rufe("schueler", "GET", "/me/noten").json()
    pruefe(any(x["bezeichnung"] == "KA 1" for x in n), "Schüler sieht freigegebene Note", str(n))
else:
    print("   Lehrkraft unterrichtet FI24a nicht, Noten-Test übersprungen", [(u["klasse_id"], u["fach_id"]) for u in uts if u["lehrkraft_id"] == lk_id])
if fremd_u:
    r = rufe("lehrkraft", "POST", S + "/klassen/1/noten", json={"schueler_id": lara["id"], "fach_id": fremd_u[0]["fach_id"], "art": "klassenarbeit",
                                                               "bezeichnung": "Fremd", "note": 6, "datum": str(heute)})
    pruefe(r.status_code == 403, "Note in fremdem Fach -> 403", r.text)

print("== Schüler-App ==")
for p in ["stundenplan", "vertretungen", "fehlzeiten", "noten", "hausaufgaben"]:
    r = rufe("schueler", "GET", "/me/" + p)
    pruefe(r.status_code == 200, f"/me/{p}", r.text)
sp = rufe("schueler", "GET", "/me/stundenplan").json()
pruefe(len(sp["stunden"]) > 0, f"Schüler-Stundenplan hat {len(sp['stunden'])} Stunden", "")
txt = str([rufe("schueler", "GET", "/me/" + p).json() for p in ["stundenplan", "vertretungen", "fehlzeiten", "noten", "hausaufgaben"]])
for verboten in ["@", "soll", "abwesen", "Brandt'", "bemerkung"]:
    pruefe(verboten not in txt, f"Schüler-Antworten ohne '{verboten}'", txt[txt.find(verboten) - 80: txt.find(verboten) + 80] if verboten in txt else "")
v = rufe("schueler", "GET", "/me/vertretungen", params={"von": str(heute), "bis": str(datum)}).json()
print("   Vertretungen Schüler:", v[:3])

print("== Abrechnung ==")
monat = datum.strftime("%Y-%m")
for u in ["planer", "lehrkraft", "sekretariat", "schulleitung"]:
    r = rufe(u, "GET", S + "/abrechnung", params={"monat": monat})
    pruefe(r.status_code == 200, f"Abrechnung ({u})", r.text)
lk = rufe("lehrkraft", "GET", S + "/abrechnung", params={"monat": monat}).json()["lehrkraefte"]
pruefe(len(lk) == 1 and lk[0]["lehrkraft_id"] == lk_id, "Lehrkraft sieht nur eigenes Konto", str(lk))
pruefe(lk[0]["ausgefallen"] >= 1, "Ausfall wird gezählt", str(lk))

print("== Aufräumen / Rücknahme ==")
r = rufe("planer", "DELETE", f"{S}/vertretungen/{vert_id}")
pruefe(r.status_code == 204, "Vertretung zurücknehmen", r.text)
glocke = rufe("lehrkraft", "GET", S + "/benachrichtigungen").json()
print("   Glocke Lehrkraft:", str(glocke)[:300])
r = rufe("lehrkraft", "DELETE", f"{S}/abwesenheiten/{abw_id}")
print("   Abwesenheit löschen mit eingetragenen Vertretungen:", r.status_code, r.text[:200])
bedarf2 = rufe("planer", "GET", S + "/vertretungsplan", params={"datum": str(datum)}).json()
print("   Bedarf danach:", str(bedarf2)[:300])

print("\nBEFUNDE:", len(befunde))
for b in befunde:
    print(" -", b)
