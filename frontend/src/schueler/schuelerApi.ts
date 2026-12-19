// Typen der Schüler-API (/api/me/...). Die Schüler-App ruft nichts anderes auf (#106).

export type MeStunde = {
  planstunde_id: number
  tag: number
  stunde: number
  fach: { kuerzel: string; name: string }
  lehrkraft: { kuerzel: string; nachname: string }
  raum: string | null
}
export type MeStundenplan = {
  schule: { name: string; tage_pro_woche: number; stunden_pro_tag: number }
  schueler: { vorname: string; nachname: string; klasse: string }
  plan_vorhanden: boolean
  stunden: MeStunde[]
}
export type MeVertretung = {
  datum: string
  tag: number
  stunde: number
  planstunde_id: number
  fach: { kuerzel: string; name: string }
  art: 'vertretung' | 'ausfall'
  vertretung: { kuerzel: string; nachname: string } | null
  raum: string | null
}
export type MeFehlzeiten = {
  stunden: number
  entschuldigt: number
  unentschuldigt: number
  liste: { datum: string; stunde: number; fach: string | null; entschuldigt: boolean }[]
}
export type MeNote = {
  fach: { kuerzel: string; name: string }
  art: 'klassenarbeit' | 'test' | 'muendlich' | 'sonstiges'
  bezeichnung: string
  note: number
  datum: string
}

export type MeHausaufgabe = {
  datum: string
  stunde: number
  fach: { kuerzel: string; name: string } | null
  hausaufgaben: string
}

export const NOTENARTEN: Record<MeNote['art'], string> = {
  klassenarbeit: 'Klassenarbeit',
  test: 'Test',
  muendlich: 'Mündlich',
  sonstiges: 'Sonstiges',
}

export const WOCHENTAGE = ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag']

/** Datum als JJJJ-MM-TT in Ortszeit (toISOString wäre UTC und um Mitternacht einen Tag daneben). */
export function isoDatum(d: Date): string {
  const zwei = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${zwei(d.getMonth() + 1)}-${zwei(d.getDate())}`
}

/** Wochentag 1 (Montag) bis 7 (Sonntag). */
export function wochentag(d: Date): number {
  return ((d.getDay() + 6) % 7) + 1
}

/** Heute, oder am Wochenende bzw. nach Schulschluss der Woche der nächste Schultag. */
export function naechsterSchultag(jetzt: Date, tageProWoche: number): Date {
  const d = new Date(jetzt.getFullYear(), jetzt.getMonth(), jetzt.getDate())
  while (wochentag(d) > tageProWoche) d.setDate(d.getDate() + 1)
  return d
}

/** Montag der Woche, in der das Datum liegt. */
export function montagDerWoche(d: Date): Date {
  const m = new Date(d.getFullYear(), d.getMonth(), d.getDate())
  m.setDate(m.getDate() - (wochentag(m) - 1))
  return m
}

export function datumLang(iso: string): string {
  return new Date(`${iso}T12:00:00`).toLocaleDateString('de-DE', { weekday: 'long', day: 'numeric', month: 'long' })
}

export function datumKurz(iso: string): string {
  return new Date(`${iso}T12:00:00`).toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' })
}
