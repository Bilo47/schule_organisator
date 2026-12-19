"""Lastprüfung: viele gleichzeitige Anfragen auf die typischen Morgen-Endpunkte. Misst Antwortzeiten (p50/p95/max) und Fehler."""
import statistics, sys, time
from concurrent.futures import ThreadPoolExecutor
import requests
from api import API, token

S = API + "/schulen/1"
ziele = [
    ("schueler", API + "/me/stundenplan"), ("schueler", API + "/me/vertretungen"), ("schueler", API + "/me/noten"),
    ("lehrkraft", S + "/mein-tag"), ("planer", S + "/uebersicht"), ("planer", S + "/vertretungsplan?datum=2026-12-21"),
    ("lehrkraft", S + "/stundenplaene/3"), ("lehrkraft", S + "/klassen/1/klassenbuch"),
]
gleichzeitig = int(sys.argv[1]) if len(sys.argv) > 1 else 50
anzahl = int(sys.argv[2]) if len(sys.argv) > 2 else 1000
toks = {u: token(u) for u in {z[0] for z in ziele}}
import threading
from requests.adapters import HTTPAdapter

class QuellAdapter(HTTPAdapter):
    """Jeder Thread nutzt eine eigene Absender-IP 127.0.0.x, damit das IP-Limit (120/min) die Messung nicht verfälscht."""
    def __init__(self, ip, **kw):
        self.ip = ip
        super().__init__(**kw)
    def init_poolmanager(self, *a, **kw):
        kw["source_address"] = (self.ip, 0)
        super().init_poolmanager(*a, **kw)

lokal = threading.local()
zaehler = iter(range(10**6))
def sitzung_holen():
    if not hasattr(lokal, "s"):
        n = next(zaehler)
        lokal.s = requests.Session()
        lokal.s.mount("http://", QuellAdapter(f"127.0.{2 + n // 250}.{1 + n % 250}"))
    return lokal.s

def eins(i):
    u, url = ziele[i % len(ziele)]
    t = time.perf_counter()
    try:
        r = sitzung_holen().get(url, headers={"Authorization": "Bearer " + toks[u], "Accept": "application/json"}, timeout=60)
        return url, r.status_code, time.perf_counter() - t, len(r.content)
    except Exception as e:
        return url, "err", time.perf_counter() - t, 0

t0 = time.perf_counter()
with ThreadPoolExecutor(gleichzeitig) as ex:
    erg = list(ex.map(eins, range(anzahl)))
gesamt = time.perf_counter() - t0
print(f"{anzahl} Anfragen, {gleichzeitig} gleichzeitig, {gesamt:.1f} s, {anzahl/gesamt:.0f} Anfragen/s")
from collections import Counter, defaultdict
print("Status:", Counter(e[1] for e in erg))
pro = defaultdict(list)
for url, st, d, n in erg:
    pro[url.replace(API, "")].append((d, n))
for url, w in pro.items():
    z = sorted(x[0] for x in w)
    print(f"  {url:45s} p50 {statistics.median(z)*1000:6.0f} ms  p95 {z[int(len(z)*0.95)-1]*1000:6.0f} ms  max {z[-1]*1000:6.0f} ms  {w[0][1]/1024:.0f} KB")
