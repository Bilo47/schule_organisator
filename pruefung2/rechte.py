"""Rechtetrennung: jede Route mit jeder Rolle, gegen config/rechte.php. Schüler und Betreiber dürfen an keine Schul-Route.

Schreibende Aufrufe gehen mit leerem Inhalt raus: Wer darf, bekommt 422 (Prüfung), wer nicht darf, 403/404.
"""
from api import ROLLEN, befunde, pruefe, rufe

S = "/schulen/1"
V = ["schuladmin", "schulleitung", "planer", "sekretariat"]
ALLE = V + ["lehrkraft"]
erlaubt = {
    "schule.lesen": ALLE, "schule.aendern": ["schuladmin"],
    "zugaenge.lesen": ["schuladmin", "schulleitung"], "zugaenge.aendern": ["schuladmin"],
    "stammdaten.lesen": ALLE, "stammdaten.aendern": ["schuladmin", "planer"],
    "lehrkraefte.lesen": V, "lehrkraefte.aendern": ["planer"],
    "stundenplan.lesen": ALLE, "stundenplan.erstellen": ["planer"],
    "abwesenheit.lesen": ALLE, "abwesenheit.melden": ["schulleitung", "planer", "sekretariat", "lehrkraft"],
    "vertretung.lesen": ALLE, "vertretung.aendern": ["planer"],
    "abrechnung.lesen": ["schulleitung", "planer", "sekretariat", "lehrkraft"],
    "klassenbuch.lesen": ["schulleitung", "lehrkraft"], "klassenbuch.aendern": ["lehrkraft"],
    "uebersicht.lesen": V, "meintag.lesen": ["lehrkraft"], "benachrichtigungen.lesen": ALLE,
    "schueler.lesen": ALLE, "schueler.aendern": ["schuladmin", "sekretariat"],
    "fehlzeiten.lesen": ["schulleitung", "lehrkraft"], "fehlzeiten.aendern": ["schulleitung", "lehrkraft"],
    "noten.lesen": ["schulleitung", "lehrkraft"], "noten.aendern": ["lehrkraft"],
}
routen = [
    ("GET", "", "schule.lesen"), ("PUT", "", "schule.aendern"),
    ("GET", "/zugaenge", "zugaenge.lesen"), ("POST", "/zugaenge", "zugaenge.aendern"),
    ("GET", "/faecher", "stammdaten.lesen"), ("POST", "/faecher", "stammdaten.aendern"), ("PUT", "/faecher/1", "stammdaten.aendern"),
    ("GET", "/klassen", "stammdaten.lesen"), ("POST", "/klassen", "stammdaten.aendern"), ("PUT", "/klassen/1", "stammdaten.aendern"),
    ("GET", "/raeume", "stammdaten.lesen"), ("POST", "/raeume", "stammdaten.aendern"),
    ("GET", "/unterrichte", "stammdaten.lesen"), ("POST", "/unterrichte", "stammdaten.aendern"),
    ("GET", "/lehrkraefte", "lehrkraefte.lesen"), ("POST", "/lehrkraefte", "lehrkraefte.aendern"), ("PUT", "/lehrkraefte/1", "lehrkraefte.aendern"),
    ("GET", "/schueler", "schueler.lesen"), ("POST", "/schueler", "schueler.aendern"), ("POST", "/schueler-import", "schueler.aendern"),
    ("GET", "/stundenplaene", "stundenplan.lesen"), ("GET", "/stundenplaene/3", "stundenplan.lesen"),
    ("GET", "/abwesenheiten", "abwesenheit.lesen"), ("POST", "/abwesenheiten", "abwesenheit.melden"),
    ("GET", "/vertretungsplan?datum=2026-12-21", "vertretung.lesen"), ("POST", "/vertretungen", "vertretung.aendern"),
    ("GET", "/abrechnung?monat=2026-12", "abrechnung.lesen"),
    ("GET", "/klassen/1/klassenbuch", "klassenbuch.lesen"), ("POST", "/klassen/1/klassenbuch", "klassenbuch.aendern"),
    ("GET", "/uebersicht", "uebersicht.lesen"), ("GET", "/mein-tag", "meintag.lesen"),
    ("GET", "/benachrichtigungen", "benachrichtigungen.lesen"),
    ("GET", "/klassen/1/fehlzeiten", "fehlzeiten.lesen"), ("PUT", "/fehlzeiten/1", "fehlzeiten.aendern"),
    ("GET", "/klassen/1/noten", "noten.lesen"), ("POST", "/klassen/1/noten", "noten.aendern"),
]

print("== Rechtematrix: %d Routen x %d Rollen ==" % (len(routen), len(ROLLEN)))
fehler = 0
for methode, pfad, aktion in routen:
    for rolle in ROLLEN:
        r = rufe(rolle, methode, S + pfad, json={} if methode != "GET" else None)
        darf = rolle in erlaubt[aktion]
        ok = (r.status_code in (200, 201, 422)) if darf else (r.status_code in (403, 404))
        if rolle in ("schueler", "betreiber") and r.status_code != 404:
            ok = False
        if not ok:
            fehler += 1
            pruefe(False, f"{rolle} {methode} {pfad} ({aktion})", f"{r.status_code} {r.text[:150]}")
pruefe(fehler == 0, "Rechtematrix vollständig eingehalten", f"{fehler} Abweichungen")

print("== Schüler-API nur für Schüler ==")
for rolle in ROLLEN:
    r = rufe(rolle, "GET", "/me/noten")
    pruefe((r.status_code == 200) == (rolle == "schueler"), f"/me/noten als {rolle} -> {r.status_code}", r.text[:100])
r = rufe("schueler", "GET", "/me/noten?schueler_id=2")
pruefe("schueler_id" not in r.text, "Parameter schueler_id wird ignoriert", r.text[:100])

print("== Ohne / mit kaputtem Token ==")
for pfad in ["/me", S, S + "/schueler", "/me/noten"]:
    r = rufe(None, "GET", pfad)
    pruefe(r.status_code == 401, f"ohne Token {pfad} -> 401", str(r.status_code))
import base64, json
t = rufe.__globals__["token"]("lehrkraft")
kopf, inhalt, sig = t.split(".")
daten = json.loads(base64.urlsafe_b64decode(inhalt + "=="))
daten["preferred_username"] = "schulleitung"
gefaelscht = kopf + "." + base64.urlsafe_b64encode(json.dumps(daten).encode()).decode().rstrip("=") + "." + sig
import requests
r = requests.get("" + __import__("api").API + "/me", headers={"Authorization": "Bearer " + gefaelscht, "Accept": "application/json"})
pruefe(r.status_code == 401, "Verändertes Token (anderer Benutzername) -> 401", str(r.status_code))
none_kopf = base64.urlsafe_b64encode(b'{"alg":"none","typ":"JWT"}').decode().rstrip("=")
r = requests.get("" + __import__("api").API + "/me", headers={"Authorization": f"Bearer {none_kopf}.{inhalt}.", "Accept": "application/json"})
pruefe(r.status_code == 401, "alg=none -> 401", str(r.status_code))

print("== Datenumfang je Rolle ==")
lk = rufe("lehrkraft", "GET", S + "/vertretungsplan?datum=2026-12-21").json()
pruefe("zusatzstunden_im_monat" not in json.dumps(lk), "Lehrkraft sieht keine Zusatzstunden-Konten anderer im Vertretungsplan",
       "Vorschläge enthalten zusatzstunden_im_monat anderer Lehrkräfte")
ab = rufe("lehrkraft", "GET", S + "/abwesenheiten").json()
pruefe(not ab or all(isinstance(a, dict) and a["lehrkraft_id"] == 3 for a in ab), "Lehrkraft sieht nur eigene Abwesenheiten", f"{len(ab)} Einträge, auch fremde")
sp = rufe("lehrkraft", "GET", S + "/stundenplaene/3").text
pruefe("email" not in sp and "soll" not in sp, "Stundenplan für Lehrkraft ohne E-Mail/Soll", sp[:0])
kl = rufe("lehrkraft", "GET", S + "/klassen").text
pruefe("@" not in kl, "Klassenliste für Lehrkraft ohne Verteiler-E-Mails", kl[:200])
sch = rufe("lehrkraft", "GET", S + "/schueler").json()
pruefe(len(sch) <= 8, f"Lehrkraft sieht nur Schüler eigener Klassen ({len(sch)} sichtbar)", f"{len(sch)} Schüler aller Klassen")
kb = rufe("lehrkraft", "GET", S + "/klassen/2/klassenbuch")
fz = rufe("lehrkraft", "GET", S + "/klassen/5/fehlzeiten")
print("   Lehrkraft liest Klassenbuch/Fehlzeiten beliebiger Klassen:", kb.status_code, fz.status_code)
me = rufe("schulleitung", "GET", S).text
print("   Schule:", me[:200])

print("\nBEFUNDE:", len(befunde))
for b in befunde:
    print(" -", b)
