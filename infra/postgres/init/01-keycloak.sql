-- Eigene Datenbank und eigener Benutzer für Keycloak (nur lokal).
CREATE USER keycloak WITH PASSWORD 'keycloak';
CREATE DATABASE keycloak OWNER keycloak;
