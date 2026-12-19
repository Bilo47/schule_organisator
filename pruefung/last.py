"""Einfacher Lastgenerator: N parallele Nutzer rufen T Sekunden lang zufällige Schulen/Endpunkte ab.
Aufruf: python3 last.py NUTZER SEKUNDEN PFAD_VORLAGE [SCHUL_IDS]   z. B. '/api/schulen/{s}/lehrkraefte'"""
import http.client, threading, time, sys, random, statistics
n, dauer, vorlage = int(sys.argv[1]), float(sys.argv[2]), sys.argv[3]
ids = [int(x) for x in sys.argv[4].split(',')] if len(sys.argv) > 4 else [1]
zeiten, codes, lock = [], {}, threading.Lock()
ende = time.time() + dauer
def nutzer():
    while time.time() < ende:
        pfad = vorlage.format(s=random.choice(ids))
        t = time.time()
        try:
            c = http.client.HTTPConnection('127.0.0.1', 8080, timeout=30); c.request('GET', pfad, headers={'Accept': 'application/json'})
            r = c.getresponse(); r.read(); code = r.status; c.close()
        except Exception as e: code = type(e).__name__
        with lock: zeiten.append((time.time()-t)*1000); codes[code] = codes.get(code, 0)+1
th = [threading.Thread(target=nutzer) for _ in range(n)]; [x.start() for x in th]; [x.join() for x in th]
z = sorted(zeiten); q = lambda p: z[min(len(z)-1, int(len(z)*p))]
print(f"{vorlage} nutzer={n} anfragen={len(z)} req/s={len(z)/dauer:.1f} p50={q(.5):.0f}ms p95={q(.95):.0f}ms p99={q(.99):.0f}ms max={z[-1]:.0f}ms codes={codes}")
