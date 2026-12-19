"""Gemeinsame Helfer für die Prüfskripte: Tokens holen und die API aufrufen.

Nur für die lokale Prüfumgebung (Keycloak-Client "pruefung" mit Passwort-Login).
"""
import time

import requests

import os
API = os.environ.get("API", "http://localhost:8080/api")
KC = "http://localhost:8180/realms/schulorganisator/protocol/openid-connect/token"
ROLLEN = ["schuladmin", "schulleitung", "planer", "sekretariat", "lehrkraft", "betreiber", "schueler"]

_tokens: dict[str, tuple[str, float]] = {}


def token(benutzer: str) -> str:
    t = _tokens.get(benutzer)
    if t and t[1] > time.time() + 30:
        return t[0]
    r = requests.post(KC, data={"grant_type": "password", "client_id": "pruefung", "username": benutzer, "password": "test"})
    r.raise_for_status()
    d = r.json()
    _tokens[benutzer] = (d["access_token"], time.time() + d["expires_in"])
    return d["access_token"]


def rufe(benutzer: str | None, methode: str, pfad: str, **kw) -> requests.Response:
    kopf = kw.pop("headers", {})
    kopf.setdefault("Accept", "application/json")
    if benutzer:
        kopf["Authorization"] = "Bearer " + token(benutzer)
    return requests.request(methode, API + pfad, headers=kopf, timeout=60, **kw)


befunde: list[str] = []


def pruefe(bedingung: bool, text: str, detail: str = "") -> bool:
    print(("  OK   " if bedingung else "  FEHL ") + text + ("" if bedingung else f"  -> {detail[:300]}"))
    if not bedingung:
        befunde.append(f"{text}: {detail[:300]}")
    return bedingung
