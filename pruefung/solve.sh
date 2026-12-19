#!/bin/bash
# solve.sh ANFRAGE.json ERGEBNIS.json  -> misst Zeit und fasst Ergebnis zusammen
s=$(date +%s.%N)
code=$(curl -s -o "$2" -w '%{http_code}' -H 'Content-Type: application/json' --data-binary @"$1" localhost:8090/api/plan)
e=$(date +%s.%N)
python3 -c "
import json,sys
try:
  d=json.load(open('$2')); print('$1 http=$code zeit=%.1fs'%($e-$s), d.get('machbar'), d.get('score'), 'zuordnungen', len(d.get('zuordnungen',[])))
except Exception as x: print('$1 http=$code zeit=%.1fs'%($e-$s), 'FEHLER', open('$2').read()[:300])
"
