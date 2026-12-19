// Kleine Hilfsfunktionen für die Laravel-API unter /api.

export const RAUMARTEN: Record<string, string> = {
  normal: 'Normaler Raum',
  edv: 'EDV-Raum',
  sporthalle: 'Sporthalle',
  fachraum_nw: 'Fachraum Naturwissenschaften',
  werkstatt: 'Werkstatt',
}

export type Fach = { id: number; kuerzel: string; name: string; raumart: string }
export type Sperrzeit = { tag: number; stunde: number }
export type Lehrkraft = {
  id: number
  kuerzel: string
  vorname: string
  nachname: string
  email: string | null
  soll_stunden: number
  faecher: Pick<Fach, 'id' | 'kuerzel'>[]
  sperrzeiten: Sperrzeit[]
}
export type Klasse = { id: number; name: string; benachrichtigung_email: string | null }
export type Raum = { id: number; name: string; raumart: string }
export type Unterricht = {
  id: number
  wochenstunden: number
  klasse: Pick<Klasse, 'id' | 'name'>
  fach: Fach
  lehrkraft: Pick<Lehrkraft, 'id' | 'kuerzel'>
}
export type Schule = { id: number; name: string; tage_pro_woche: number; stunden_pro_tag: number }
export type Planstunde = {
  id: number
  tag: number
  stunde: number
  raum: Raum | null
  unterricht: {
    klasse: Pick<Klasse, 'id' | 'name'>
    fach: Fach
    lehrkraft: Pick<Lehrkraft, 'id' | 'kuerzel' | 'vorname' | 'nachname'>
  }
}
export type Stundenplan = {
  id: number
  status: 'wartet' | 'rechnet' | 'fertig' | 'unvollstaendig' | 'fehler'
  aktiv: boolean
  machbar: boolean | null
  score: string | null
  harte_verstoesse: number | null
  weiche_strafpunkte: number | null
  rechenzeit_sekunden: number | null
  fehlermeldung: string | null
  nicht_verplant: number | null
  regelverstoesse: { regel: string; hart: boolean; anzahl: number }[] | null
  created_at: string
  planstunden?: Planstunde[]
}
export type Vorschlag = {
  lehrkraft_id: number
  kuerzel: string
  name: string
  hat_fach: boolean
  zusatzstunden_im_monat: number
}
export type Vertretung = {
  id: number
  art: 'vertretung' | 'ausfall'
  vertretung_lehrkraft: Pick<Lehrkraft, 'id' | 'kuerzel' | 'vorname' | 'nachname'> | null
  benachrichtigt_am: string | null
}
export type Bedarf = { planstunde: Planstunde; vertretung: Vertretung | null; vorschlaege: Vorschlag[] }
export type Abwesenheit = {
  id: number
  von: string
  bis: string
  lehrkraft: Pick<Lehrkraft, 'id' | 'kuerzel' | 'vorname' | 'nachname'>
}
export type AbrechnungZeile = {
  lehrkraft_id: number
  kuerzel: string
  name: string
  soll_stunden_pro_woche: number
  plan_stunden_pro_woche: number
  ausgefallen: number
  zusatzstunden: number
  saldo: number
}
export type Schueler = {
  id: number
  vorname: string
  nachname: string
  kennung: string | null
  klasse_id: number
  klasse?: Pick<Klasse, 'id' | 'name'>
}
export type ZugangEintrag = {
  id: number
  benutzername: string
  rolle: string
  lehrkraft: Pick<Lehrkraft, 'id' | 'kuerzel'> | null
  schueler: Pick<Schueler, 'id' | 'vorname' | 'nachname' | 'klasse_id'> | null
}
export type ImportErgebnis = {
  probelauf: boolean
  neu: number
  aktualisiert: number
  unveraendert: number
  logins: number
  zeilen: { zeile: number; nachname: string; vorname: string; klasse: string; aktion: 'neu' | 'aktualisiert' | 'unveraendert'; benutzername: string | null }[]
}
export type Fehlzeit = {
  id: number
  datum: string
  stunde: number
  entschuldigt: boolean
  schueler: Pick<Schueler, 'id' | 'vorname' | 'nachname'>
}
export type KlassenbuchEintrag = {
  id: number
  datum: string
  stunde: number
  thema: string
  hausaufgaben: string | null
  fach: Pick<Fach, 'id' | 'kuerzel'> | null
  fehlzeiten: Fehlzeit[]
}
export const NOTENARTEN: Record<string, string> = {
  klassenarbeit: 'Klassenarbeit',
  test: 'Test',
  muendlich: 'Mündlich',
  sonstiges: 'Sonstiges',
}
export type Note = {
  id: number
  art: string
  bezeichnung: string
  note: number
  datum: string
  freigegeben_am: string | null
  lehrkraft_id: number | null
  schueler: Pick<Schueler, 'id' | 'vorname' | 'nachname'>
  fach: Pick<Fach, 'id' | 'kuerzel' | 'name'>
  lehrkraft?: Pick<Lehrkraft, 'id' | 'kuerzel'> | null
}

type LehrkraftKurz = Pick<Lehrkraft, 'id' | 'kuerzel' | 'vorname' | 'nachname'>

/** Startseite der Verwaltung (GET /schulen/{id}/uebersicht). */
export type Uebersicht = {
  datum: string
  kennzahlen: {
    vertretungen: number
    offen: number
    abwesend: number
    lehrkraefte: number
    ausfallquote: number | null
    ausfallquote_vorwoche: number | null
  }
  stundenplan: {
    aktiv: { id: number; machbar: boolean; harte_verstoesse: number | null; erstellt_am: string | null } | null
    berechnung_laeuft: boolean
  }
  vertretungen: { planstunde: Planstunde; vertretung: Vertretung | null }[]
  abwesend: { lehrkraft: LehrkraftKurz; von: string; bis: string }[]
  aufgaben: { art: string; dringend: boolean; titel: string; text: string; seite: string; knopf: string }[]
  versendet: { zeit: string; klasse: string; text: string }[]
}

/** Eine Stunde in „Mein Tag“ der Lehrkraft. */
export type MeineStunde = {
  planstunde_id: number
  stunde: number
  beginn: string | null
  ende: string | null
  klasse: Pick<Klasse, 'id' | 'name'>
  fach: Pick<Fach, 'id' | 'kuerzel' | 'name'>
  raum: Pick<Raum, 'id' | 'name'> | null
  art: 'unterricht' | 'vertretung'
  fuer: string | null
  vertreten_durch: string | null
  status: null | 'entfaellt' | 'vertreten' | 'ungeregelt'
  klassenbuch: { id: number; thema: string; hausaufgaben: string | null; fehlende_schueler: number[] } | null
  eintrag_offen: boolean
}

export type MeinTag = {
  datum: string
  abwesend: boolean
  stunden: MeineStunde[]
  zusatzstunden_im_monat: number
  ausgefallen_im_monat: number
  offene_eintraege: number
  zeitraster?: Record<string, string>
}

export type Benachrichtigung = {
  id: number
  art: string
  titel: string
  text: string | null
  seite: string | null
  gelesen_am: string | null
  created_at: string
}

export const TAGE = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa']

export class ApiFehler extends Error {}

/** Liefert das Anmelde-Token; main.tsx setzt hier Keycloak ein, Tests lassen es leer. */
let tokenQuelle: () => Promise<string | undefined> = async () => undefined
export function setzeTokenQuelle(quelle: () => Promise<string | undefined>) {
  tokenQuelle = quelle
}

async function anfrage<T>(methode: string, pfad: string, daten?: unknown): Promise<T> {
  const token = await tokenQuelle()
  const antwort = await fetch(`/api${pfad}`, {
    method: methode,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: daten === undefined ? undefined : JSON.stringify(daten),
  })
  if (antwort.status === 204) return undefined as T
  const json = await antwort.json().catch(() => ({}))
  if (!antwort.ok) {
    // Laravel liefert Validierungsfehler als { message, errors: { feld: [text] } }.
    const fehler = json.errors ? Object.values(json.errors as Record<string, string[]>).flat().join(' ') : json.message
    throw new ApiFehler(fehler || `Fehler ${antwort.status}`)
  }
  return json as T
}

export const api = {
  get: <T>(pfad: string) => anfrage<T>('GET', pfad),
  post: <T>(pfad: string, daten?: unknown) => anfrage<T>('POST', pfad, daten ?? {}),
  put: <T>(pfad: string, daten: unknown) => anfrage<T>('PUT', pfad, daten),
  delete: (pfad: string) => anfrage<void>('DELETE', pfad),
}

/** Rückfrage vor Löschen und Zurücknehmen (#79). */
export function bestaetigt(frage: string): boolean {
  return window.confirm(frage)
}

export function heute(): string {
  return new Date().toISOString().slice(0, 10)
}
