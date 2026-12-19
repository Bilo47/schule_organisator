import { fireEvent, render, screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import App from '../App'
import SchuelerApp from './SchuelerApp'
import { naechsterSchultag } from './schuelerApi'

const lara = { benutzername: 'schueler', name: 'Lara Brandt', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'schueler', lehrkraft_id: null, schueler_id: 1 }] }
const plan = {
  schule: { name: 'Demo-Schule', tage_pro_woche: 5, stunden_pro_tag: 8 },
  schueler: { vorname: 'Lara', nachname: 'Brandt', klasse: 'FI24a' },
  plan_vorhanden: true,
  stunden: [
    { planstunde_id: 1, tag: 1, stunde: 1, fach: { kuerzel: 'MA', name: 'Mathematik' }, lehrkraft: { kuerzel: 'WEB', nachname: 'Weber' }, raum: 'A101' },
    { planstunde_id: 2, tag: 1, stunde: 2, fach: { kuerzel: 'DE', name: 'Deutsch' }, lehrkraft: { kuerzel: 'MUE', nachname: 'Müller' }, raum: 'A102' },
    { planstunde_id: 3, tag: 2, stunde: 1, fach: { kuerzel: 'EN', name: 'Englisch' }, lehrkraft: { kuerzel: 'SCH', nachname: 'Schmidt' }, raum: 'A103' },
  ],
}
// Montag, 14.12.2026
const montag = new Date(2026, 11, 14, 9, 0)
const vertretungen = [
  { datum: '2026-12-14', tag: 1, stunde: 1, planstunde_id: 1, fach: { kuerzel: 'MA', name: 'Mathematik' }, art: 'vertretung', vertretung: { kuerzel: 'NEU', nachname: 'Neumann' }, raum: 'A101' },
  { datum: '2026-12-14', tag: 1, stunde: 2, planstunde_id: 2, fach: { kuerzel: 'DE', name: 'Deutsch' }, art: 'ausfall', vertretung: null, raum: 'A102' },
  { datum: '2026-12-15', tag: 2, stunde: 1, planstunde_id: 3, fach: { kuerzel: 'EN', name: 'Englisch' }, art: 'ausfall', vertretung: null, raum: 'A103' },
]
const fehlzeiten = { stunden: 2, entschuldigt: 1, unentschuldigt: 1, liste: [
  { datum: '2026-12-10', stunde: 3, fach: 'MA', entschuldigt: false },
  { datum: '2026-12-04', stunde: 1, fach: 'MA', entschuldigt: true },
] }
const noten = [
  { fach: { kuerzel: 'MA', name: 'Mathematik' }, art: 'klassenarbeit', bezeichnung: 'Klassenarbeit 1', note: 2, datum: '2026-11-20' },
  { fach: { kuerzel: 'MA', name: 'Mathematik' }, art: 'test', bezeichnung: 'Test 1', note: 3, datum: '2026-11-27' },
]

function apiMock(routen: Record<string, unknown>) {
  return vi.fn((url: string) => {
    const pfad = url.replace(/^\/api/, '').split('?')[0]
    return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve(pfad in routen ? routen[pfad] : []) })
  })
}

const hausaufgaben = [{ datum: '2026-12-11', stunde: 2, fach: { kuerzel: 'DE', name: 'Deutsch' }, hausaufgaben: 'S. 84, Aufgabe 2 und 3' }]
const meRouten = { '/me/hausaufgaben': hausaufgaben, '/me/stundenplan': plan, '/me/vertretungen': vertretungen, '/me/fehlzeiten': fehlzeiten, '/me/noten': noten }

describe('Schüler-App', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('Schüler landen nach dem Login in ihrer eigenen App, ohne Verwaltungsseiten', async () => {
    const fetchMock = apiMock({ '/status': { version: '0.1.0' }, '/me': lara, '/schulen': [{ id: 1, name: 'Demo', tage_pro_woche: 5, stunden_pro_tag: 8 }], ...meRouten })
    vi.stubGlobal('fetch', fetchMock)
    render(<App />)
    expect(await screen.findByRole('heading', { name: 'Hallo Lara' })).toBeInTheDocument()
    expect(await screen.findByText('Klasse FI24a · Demo-Schule')).toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: 'Schul-Organisator' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Klassenbuch' })).not.toBeInTheDocument()
    // Die Schüler-App ruft nur /api/me/... auf, keine Schul-Routen.
    const aufrufe = fetchMock.mock.calls.map(([url]) => url as string)
    expect(aufrufe.filter((u) => u.startsWith('/api/schulen/'))).toEqual([])
  })

  it('zeigt heute Vertretung und Ausfall markiert und spätere Änderungen', async () => {
    vi.stubGlobal('fetch', apiMock(meRouten))
    render(<SchuelerApp jetzt={montag} />)
    expect(await screen.findByRole('heading', { name: 'Heute' })).toBeInTheDocument()
    expect(screen.getByText('Montag, 14. Dezember')).toBeInTheDocument()
    const liste = screen.getByRole('list', { name: 'Stunden' })
    expect(within(liste).getByText('Vertretung: Neumann (NEU)')).toBeInTheDocument()
    expect(within(liste).getByText('Entfällt')).toBeInTheDocument()
    expect(screen.getByText(/Änderungen heute:/)).toBeInTheDocument()
    const weitere = screen.getByRole('list', { name: 'Weitere Änderungen' })
    expect(within(weitere).getByText('Englisch')).toBeInTheDocument()
    expect(await screen.findByText(/S. 84, Aufgabe 2 und 3/)).toBeInTheDocument()
  })

  it('zeigt die Woche als Raster', async () => {
    vi.stubGlobal('fetch', apiMock(meRouten))
    render(<SchuelerApp jetzt={montag} />)
    fireEvent.click(await screen.findByRole('button', { name: 'Woche' }))
    expect(await screen.findByRole('table')).toBeInTheDocument()
    expect(screen.getAllByText('entfällt')).toHaveLength(2)
  })

  it('zeigt Fehlzeiten und freigegebene Noten mit Schnitt', async () => {
    vi.stubGlobal('fetch', apiMock(meRouten))
    render(<SchuelerApp jetzt={montag} />)
    fireEvent.click(await screen.findByRole('button', { name: 'Fehlzeiten' }))
    expect(await screen.findByText('noch nicht entschuldigt')).toBeInTheDocument()
    expect(screen.getByText('entschuldigt', { selector: '.chip' })).toBeInTheDocument()
    expect(screen.getByText('offen')).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Noten' }))
    expect(await screen.findByText('Schnitt 2,5')).toBeInTheDocument()
    expect(screen.getByText('Klassenarbeit 1')).toBeInTheDocument()
  })

  it('meldet, wenn noch kein Plan veröffentlicht ist', async () => {
    vi.stubGlobal('fetch', apiMock({ ...meRouten, '/me/stundenplan': { ...plan, plan_vorhanden: false, stunden: [] } }))
    render(<SchuelerApp jetzt={montag} />)
    expect(await screen.findByText('Deine Schule hat noch keinen Stundenplan veröffentlicht.')).toBeInTheDocument()
  })

  it('springt am Wochenende auf den nächsten Schultag', () => {
    const samstag = new Date(2026, 11, 19, 10, 0)
    expect(naechsterSchultag(samstag, 5).getDate()).toBe(21)
    expect(naechsterSchultag(montag, 5).getDate()).toBe(14)
  })
})
