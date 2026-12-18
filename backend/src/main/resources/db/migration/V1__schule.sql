-- Grundtabelle: Jede Schule ist ein eigener Mandant.
-- Später hängen alle fachlichen Tabellen über schule_id daran (Row-Level-Security).
CREATE TABLE schule (
    id          UUID PRIMARY KEY,
    name        VARCHAR(200) NOT NULL,
    schulnummer VARCHAR(20)  UNIQUE,
    erstellt_am TIMESTAMPTZ  NOT NULL DEFAULT now()
);
