#!/bin/bash
# Startet für mehrere Schulen gleichzeitig die Planerstellung und misst, wann jeder Plan fertig ist.
B=http://127.0.0.1:8080/api; SCHULEN="$@"; start=$(date +%s)
declare -A PLAN
for s in $SCHULEN; do PLAN[$s]=$(curl -s -X POST -H 'Accept: application/json' $B/schulen/$s/stundenplaene | python3 -c "import json,sys;print(json.load(sys.stdin)['id'])"); done
offen="$SCHULEN"
while [ -n "$offen" ]; do
  neu=""
  for s in $offen; do
    st=$(curl -s $B/schulen/$s/stundenplaene/${PLAN[$s]} | python3 -c "import json,sys;print(json.load(sys.stdin)['status'])")
    if [ "$st" = fertig ] || [ "$st" = fehler ]; then echo "Schule $s: $st nach $(( $(date +%s)-start )) s"; else neu="$neu $s"; fi
  done
  offen=$(echo $neu); sleep 3
done
