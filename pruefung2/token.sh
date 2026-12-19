#!/bin/bash
# Holt ein Zugangstoken für einen Testnutzer über den nur lokal angelegten Client "pruefung".
curl -s -X POST http://localhost:8180/realms/schulorganisator/protocol/openid-connect/token \
  -d grant_type=password -d client_id=pruefung -d username="$1" -d password="${2:-test}" | python3 -c 'import sys,json;print(json.load(sys.stdin).get("access_token",""))'
