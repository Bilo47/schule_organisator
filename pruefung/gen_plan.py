"""Erzeugt eine synthetische, lösbare Schule als Solver-Anfrage (JSON auf stdout).
Aufruf: python3 gen_plan.py KLASSEN [SEKUNDEN] [TAGE] [STUNDEN] [RAUM_FAKTOR]"""
import json, sys, random
k = int(sys.argv[1]); sek = int(sys.argv[2]) if len(sys.argv) > 2 else 60
tage = int(sys.argv[3]) if len(sys.argv) > 3 else 5
std = int(sys.argv[4]) if len(sys.argv) > 4 else 8
rf = float(sys.argv[5]) if len(sys.argv) > 5 else 1.1
rnd = random.Random(7)
# Stundentafel pro Klasse: 30 Wochenstunden
tafel = [(1,4),(2,4),(3,4),(4,3),(5,3),(6,2),(7,2),(8,2),(9,2),(10,2),(11,2)]
zeitslots = [{"id": t*100+s, "tag": t, "stunde": s} for t in range(1,tage+1) for s in range(1,std+1)]
raeume = [{"id": i+1, "name": f"R{i+1}"} for i in range(max(1,int(k*rf)))]
unterrichte, last, uid = [], {}, 1
lehrer = list(range(1, int(k*30/24)+2))
for c in range(1, k+1):
    for fach, h in tafel:
        # Lehrkraft mit geringster Last
        l = min(lehrer, key=lambda x: (last.get(x,0), (x*31+fach) % 17))
        last[l] = last.get(l,0)+h
        unterrichte.append({"id": uid, "klasseId": c, "fachId": fach, "lehrkraftId": l, "wochenstunden": h}); uid += 1
sperr = []
for l in lehrer[::4]:
    for _ in range(4):
        sperr.append({"lehrkraftId": l, "zeitslotId": rnd.choice(zeitslots)["id"]})
print(json.dumps({"zeitslots": zeitslots, "raeume": raeume, "unterrichte": unterrichte, "sperrzeiten": sperr, "sekundenLimit": sek}))
print(f"klassen={k} lektionen={sum(u['wochenstunden'] for u in unterrichte)} lehrkraefte={len(lehrer)} max_last={max(last.values())} raeume={len(raeume)}", file=sys.stderr)
