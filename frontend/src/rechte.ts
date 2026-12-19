// Spiegel von backend/config/rechte.php, nur um die Oberfläche passend zu zeigen.
// Entschieden wird immer im Backend: ein Knopf, den jemand nicht sehen soll, wäre dort trotzdem gesperrt.

export const ROLLEN = ['schuladmin', 'schulleitung', 'stundenplaner', 'sekretariat', 'lehrkraft'] as const
export type Rolle = (typeof ROLLEN)[number]

export const ROLLENNAMEN: Record<Rolle, string> = {
  schuladmin: 'Schul-Admin',
  schulleitung: 'Schulleitung',
  stundenplaner: 'Stundenplaner',
  sekretariat: 'Sekretariat',
  lehrkraft: 'Lehrkraft',
}

const VERWALTUNG: Rolle[] = ['schuladmin', 'schulleitung', 'stundenplaner', 'sekretariat']
const ALLE: Rolle[] = [...VERWALTUNG, 'lehrkraft']

const AKTIONEN = {
  'schule.aendern': ['schuladmin'],
  'zugaenge.lesen': ['schuladmin', 'schulleitung'],
  'zugaenge.aendern': ['schuladmin'],
  'stammdaten.lesen': ALLE,
  'stammdaten.aendern': ['schuladmin', 'stundenplaner'],
  'lehrkraefte.lesen': VERWALTUNG,
  'lehrkraefte.aendern': ['stundenplaner'],
  'stundenplan.lesen': ALLE,
  'stundenplan.erstellen': ['stundenplaner'],
  'abwesenheit.lesen': ALLE,
  'abwesenheit.melden': ['schulleitung', 'stundenplaner', 'sekretariat', 'lehrkraft'],
  'vertretung.lesen': ALLE,
  'vertretung.aendern': ['stundenplaner'],
  'abrechnung.lesen': ['schulleitung', 'stundenplaner', 'sekretariat', 'lehrkraft'],
  'klassenbuch.lesen': ['schulleitung', 'lehrkraft'],
  'klassenbuch.aendern': ['lehrkraft'],
  'uebersicht.lesen': VERWALTUNG,
  'meintag.lesen': ['lehrkraft'],
  'benachrichtigungen.lesen': ALLE,
} satisfies Record<string, Rolle[]>

export type Aktion = keyof typeof AKTIONEN

export type Zugang = { schule_id: number; rolle: Rolle; lehrkraft_id: number | null }
export type Ich = { benutzername: string; name: string | null; betreiber: boolean; zugaenge: Zugang[] }

/** Was die angemeldete Person an einer Schule darf. */
export type Rechte = {
  rollen: Rolle[]
  /** Nur Lehrkraft, keine Verwaltungsrolle: sieht nur eigene Daten. */
  nurLehrkraft: boolean
  lehrkraftId: number | null
  darf: (aktion: Aktion) => boolean
}

export function rechteAn(ich: Ich, schuleId: number): Rechte {
  const zugaenge = ich.zugaenge.filter((z) => z.schule_id === schuleId)
  const rollen = [...new Set(zugaenge.map((z) => z.rolle))]
  return {
    rollen,
    nurLehrkraft: rollen.length > 0 && rollen.every((r) => r === 'lehrkraft'),
    lehrkraftId: zugaenge.find((z) => z.lehrkraft_id !== null)?.lehrkraft_id ?? null,
    darf: (aktion) => rollen.some((r) => (AKTIONEN[aktion] as Rolle[]).includes(r)),
  }
}
