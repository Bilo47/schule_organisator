"""Wettläufe: gleichzeitige Eintragungen, die sich gegenseitig ausschließen müssten."""
import datetime as dt
from concurrent.futures import ThreadPoolExecutor
from api import befunde, pruefe, rufe
S = "/schulen/1"
plan = rufe("planer", "GET", S + "/stundenplaene/3").json()["planstunden"]
datum = dt.date(2027, 1, 11)  # Montag
mo = [p for p in plan if p["tag"] == 1]
from collections import defaultdict
nach_stunde = defaultdict(list)
for p in mo: nach_stunde[p["stunde"]].append(p)
stunde, zwei = next((s, ps[:2]) for s, ps in nach_stunde.items() if len(ps) >= 2)
abw = [rufe("planer", "POST", S + "/abwesenheiten", json={"lehrkraft_id": p["unterricht"]["lehrkraft"]["id"], "von": str(datum), "bis": str(datum)}).json()["id"] for p in zwei]
bedarf = rufe("planer", "GET", S + "/vertretungsplan", params={"datum": str(datum)}).json()
frei = [v["lehrkraft_id"] for v in next(b for b in bedarf if b["planstunde"]["id"] == zwei[0]["id"])["vorschlaege"]]
lk = frei[0]
def eintragen(p):
    return rufe("planer", "POST", S + "/vertretungen", json={"planstunde_id": p["id"], "datum": str(datum), "art": "vertretung", "vertretung_lehrkraft_id": lk})
with ThreadPoolExecutor(2) as ex:
    r = list(ex.map(eintragen, zwei))
codes = sorted(x.status_code for x in r)
pruefe(codes == [201, 422], "Gleiche Lehrkraft nicht gleichzeitig in zwei Klassen derselben Stunde", str(codes))
for x in r:
    if x.status_code == 201: rufe("planer", "DELETE", f"{S}/vertretungen/{x.json()['id']}")
for a in abw: rufe("planer", "DELETE", f"{S}/abwesenheiten/{a}")

print("== CSV-Import doppelt gleichzeitig ==")
csv = "Nachname;Vorname;Klasse\nRennen;Rita;FI24b\n"
with ThreadPoolExecutor(4) as ex:
    r = list(ex.map(lambda _: rufe("sekretariat", "POST", S + "/schueler-import", json={"csv": csv}), range(4)))
anzahl = len([s for s in rufe("sekretariat", "GET", S + "/schueler").json() if s["nachname"] == "Rennen"])
pruefe(anzahl == 1, "Gleichzeitiger Import legt Schülerin nur einmal an", f"{anzahl} mal angelegt, Codes {[x.status_code for x in r]}")
for s in rufe("sekretariat", "GET", S + "/schueler").json():
    if s["nachname"] == "Rennen": rufe("sekretariat", "DELETE", f"{S}/schueler/{s['id']}")

print("== Plan doppelt aktivieren (Doppelklick) ==")
with ThreadPoolExecutor(2) as ex:
    r = list(ex.map(lambda _: rufe("planer", "POST", S + "/stundenplaene/2/aktivieren"), range(2)))
aktiv = [p for p in rufe("planer", "GET", S + "/stundenplaene").json() if p["aktiv"]]
pruefe(len(aktiv) == 1, "Nach Doppelklick genau ein aktiver Plan", f"{len(aktiv)} aktive Pläne")
rufe("planer", "POST", S + "/stundenplaene/3/aktivieren")
aktiv = [p["id"] for p in rufe("planer", "GET", S + "/stundenplaene").json() if p["aktiv"]]
print("   aktiv danach:", aktiv)
print("BEFUNDE:", befunde)
