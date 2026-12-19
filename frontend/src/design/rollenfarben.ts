/** Rollen und ihre Farbe für das Kennzeichen oben rechts. Neue Rollen (Schüler, Eltern, Betrieb) hier ergänzen. */
export const ROLLEN_FARBE: Record<string, 'verwaltung' | 'planer' | 'lehrkraft' | 'schueler' | 'betrieb' | 'gast'> = {
  betreiber: 'verwaltung',
  schuladmin: 'verwaltung',
  schulleitung: 'verwaltung',
  sekretariat: 'verwaltung',
  stundenplaner: 'planer',
  lehrkraft: 'lehrkraft',
  schueler: 'schueler',
  eltern: 'schueler',
  betrieb: 'betrieb',
  ausbildungsbetrieb: 'betrieb',
  gast: 'gast',
}
