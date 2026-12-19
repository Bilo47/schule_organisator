import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import App from './App'

const schule = { id: 1, name: 'Demo-Schule', tage_pro_woche: 5, stunden_pro_tag: 8 }
const planer = { benutzername: 'planer', name: 'Paula Planer', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'stundenplaner', lehrkraft_id: null }] }
const lehrerin = { benutzername: 'lehrkraft', name: 'Clara Weber', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'lehrkraft', lehrkraft_id: 3 }] }

function antwort(daten: unknown) {
  return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve(daten) })
}

const uebersicht = {
  datum: '2026-12-07',
  kennzahlen: { vertretungen: 0, offen: 0, abwesend: 0, lehrkraefte: 14, ausfallquote: 0, ausfallquote_vorwoche: 0 },
  stundenplan: { aktiv: null, berechnung_laeuft: false },
  vertretungen: [],
  abwesend: [],
  aufgaben: [],
  versendet: [],
}
const meinTag = { datum: '2026-12-07', abwesend: false, stunden: [], zusatzstunden_im_monat: 0, ausgefallen_im_monat: 0, offene_eintraege: 0 }

/** Simuliert die Laravel-API anhand der aufgerufenen Adresse. */
function apiMock(eigene: Record<string, unknown>) {
  const routen: Record<string, unknown> = {
    '/schulen/1/uebersicht': uebersicht,
    '/schulen/1/mein-tag': meinTag,
    '/schulen/1/benachrichtigungen': { ungelesen: 0, eintraege: [] },
    ...eigene,
  }
  return vi.fn((url: string, _init?: RequestInit) => {
    const pfad = url.replace(/^\/api/, '').split('?')[0]
    return pfad in routen ? antwort(routen[pfad]) : antwort([])
  })
}

describe('App', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('zeigt den Backend-Status und die Navigation', async () => {
    vi.stubGlobal('fetch', apiMock({ '/status': { version: '0.1.0' }, '/me': planer, '/schulen': [schule] }))
    render(<App />)
    expect(screen.getByRole('heading', { name: 'Schul-Organisator' })).toBeInTheDocument()
    expect(await screen.findByText('Paula Planer')).toBeInTheDocument()
    expect(screen.getByRole('navigation', { name: 'Hauptnavigation' })).toBeInTheDocument()
    expect(await screen.findByText('Backend erreichbar (Version 0.1.0)')).toBeInTheDocument()
    // Startseite der Verwaltung ist die Übersicht.
    expect(await screen.findByRole('heading', { name: /, Paula Planer$/ })).toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Stundenplan' }))
    expect(await screen.findByRole('button', { name: 'Plan automatisch erstellen' })).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Vertretung' }))
    expect(await screen.findByRole('heading', { name: 'Vertretungsplan' })).toBeInTheDocument()
    expect(await screen.findByText('Keine Stunden zu vertreten.')).toBeInTheDocument()
  })

  it('meldet, wenn das Backend nicht erreichbar ist', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')))
    render(<App />)
    expect(await screen.findByText('Backend nicht erreichbar')).toBeInTheDocument()
  })

  it('zeigt einer Lehrkraft nur ihre Seiten und keine Planerstellung', async () => {
    const fetchMock = apiMock({ '/status': { version: '0.1.0' }, '/me': lehrerin, '/schulen': [schule] })
    vi.stubGlobal('fetch', fetchMock)
    render(<App />)
    expect(await screen.findByRole('button', { name: 'Klassenbuch' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Stammdaten' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Plan automatisch erstellen' })).not.toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Vertretung' }))
    expect(await screen.findByRole('heading', { name: 'Mich abwesend melden' })).toBeInTheDocument()
    expect(screen.queryByLabelText('Grund')).not.toBeInTheDocument()
    // Die Liste aller Lehrkräfte wird für Lehrkräfte gar nicht erst geladen.
    expect(fetchMock.mock.calls.some(([url]) => url.includes('/lehrkraefte'))).toBe(false)
  })

  it('zeigt einen fertigen Plan im Wochenraster', async () => {
    const plan = {
      id: 7, status: 'fertig', aktiv: true, machbar: true, score: '0hard/-2soft', harte_verstoesse: 0,
      weiche_strafpunkte: 2, rechenzeit_sekunden: 9, fehlermeldung: null, created_at: '2026-12-18T10:00:00Z',
    }
    const stunde = {
      id: 1, tag: 1, stunde: 1, raum: { id: 1, name: 'A101' },
      unterricht: {
        klasse: { id: 1, name: 'FI24a' },
        fach: { id: 1, kuerzel: 'MA', name: 'Mathematik' },
        lehrkraft: { id: 1, kuerzel: 'WEB', vorname: 'Clara', nachname: 'Weber' },
      },
    }
    vi.stubGlobal('fetch', apiMock({
      '/status': { version: '0.1.0' },
      '/me': planer,
      '/schulen': [schule],
      '/schulen/1/stundenplaene': [plan],
      '/schulen/1/stundenplaene/7': { ...plan, planstunden: [stunde] },
    }))
    render(<App />)
    fireEvent.click(await screen.findByRole('button', { name: 'Stundenplan' }))
    expect(await screen.findByText(/Plan ohne Konflikte erstellt in 9 Sekunden/)).toBeInTheDocument()
    expect(await screen.findByText('Mathematik')).toBeInTheDocument()
    expect(screen.getByText('WEB · A101')).toBeInTheDocument()
  })

  it('zeigt der Schulleitung die Übersicht mit Aufgaben und Abwesenden ohne Grund', async () => {
    const leitung = { benutzername: 'leitung', name: 'Petra Lange', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'schulleitung', lehrkraft_id: null }] }
    vi.stubGlobal('fetch', apiMock({
      '/status': { version: '0.1.0' },
      '/me': leitung,
      '/schulen': [schule],
      '/schulen/1/uebersicht': {
        ...uebersicht,
        kennzahlen: { ...uebersicht.kennzahlen, vertretungen: 2, offen: 1, abwesend: 1, ausfallquote: 1.8, ausfallquote_vorwoche: 2.4 },
        stundenplan: { aktiv: { id: 7, machbar: true, harte_verstoesse: 0, erstellt_am: '2026-12-04T10:00:00Z' }, berechnung_laeuft: false },
        abwesend: [{ lehrkraft: { id: 2, kuerzel: 'BEC', vorname: 'Tim', nachname: 'Becker' }, von: '2026-12-07', bis: '2026-12-09' }],
        aufgaben: [{ art: 'vertretung_offen', dringend: true, titel: '1 Vertretung offen', text: '3. Stunde, Tim Becker', seite: 'vertretung', knopf: 'Ansehen' }],
        versendet: [{ zeit: '2026-12-07T07:12:00Z', klasse: '6b', text: '5. Stunde Geschichte entfällt' }],
      },
    }))
    render(<App />)
    expect(await screen.findByText('1 noch offen')).toBeInTheDocument()
    expect(screen.getByText('Konfliktfrei')).toBeInTheDocument()
    expect(screen.getByText('0,6 Punkte besser als Vorwoche')).toBeInTheDocument()
    expect(screen.getByText('Tim Becker')).toBeInTheDocument()
    expect(screen.getByText(/Abwesend · bis/)).toBeInTheDocument()
    expect(screen.getByText(/Verteiler 6b: 5. Stunde Geschichte entfällt/)).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: 'Ansehen' }))
    expect(await screen.findByRole('heading', { name: 'Vertretungsplan' })).toBeInTheDocument()
  })

  it('zeigt einer Lehrkraft Mein Tag mit Vertretung und Klassenbuch', async () => {
    const fetchMock = apiMock({
      '/status': { version: '0.1.0' },
      '/me': lehrerin,
      '/schulen': [schule],
      '/schulen/1/schueler': [
        { id: 21, vorname: 'Emma', nachname: 'Erfunden', kennung: null, klasse_id: 1 },
        { id: 22, vorname: 'Finn', nachname: 'Fiktiv', kennung: null, klasse_id: 1 },
      ],
      '/schulen/1/mein-tag': {
        ...meinTag,
        zusatzstunden_im_monat: 3,
        offene_eintraege: 1,
        stunden: [
          { planstunde_id: 1, stunde: 1, beginn: '08:00', ende: '08:45', klasse: { id: 1, name: '7a' }, fach: { id: 1, kuerzel: 'MA', name: 'Mathematik' },
            raum: { id: 1, name: 'A104' }, art: 'vertretung', fuer: 'Tim Becker', vertreten_durch: null, status: null, klassenbuch: null, eintrag_offen: true },
          { planstunde_id: 2, stunde: 3, beginn: '09:55', ende: '10:40', klasse: { id: 1, name: '7a' }, fach: { id: 2, kuerzel: 'DE', name: 'Deutsch' },
            raum: { id: 1, name: 'A104' }, art: 'unterricht', fuer: null, vertreten_durch: null, status: null,
            klassenbuch: { id: 9, thema: 'Balladen', hausaufgaben: null, fehlende_schueler: [21] }, eintrag_offen: false },
        ],
      },
    })
    vi.stubGlobal('fetch', fetchMock)
    render(<App />)
    expect(await screen.findByText('+3 Std.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Mein Tag' })).toHaveAttribute('aria-current', 'page')
    expect(screen.queryByRole('button', { name: 'Übersicht' })).not.toBeInTheDocument()
    expect(screen.getByText('Freistunde')).toBeInTheDocument()
    expect(screen.getByText(/für Tim Becker/)).toBeInTheDocument()
    // Die Stunde ohne Eintrag ist vorausgewählt.
    expect(screen.getByRole('heading', { name: '7a Mathematik' })).toBeInTheDocument()

    fireEvent.click(screen.getByRole('button', { name: /7a · Deutsch/ }))
    expect(await screen.findByDisplayValue('Balladen')).toBeInTheDocument()
    expect(await screen.findByText('Anwesenheit · 1 von 2 da')).toBeInTheDocument()
    // Emma ist doch da, Finn fehlt.
    fireEvent.click(screen.getByRole('button', { name: 'Emma Erfunden: fehlt' }))
    fireEvent.click(screen.getByRole('button', { name: 'Finn Fiktiv: da' }))
    fireEvent.click(screen.getByRole('button', { name: /Eintrag aktualisieren/ }))
    expect(await screen.findByText('Eintrag gespeichert.')).toBeInTheDocument()
    const post = fetchMock.mock.calls.find(([url, init]) => url.includes('/klassenbuch') && (init as RequestInit)?.method === 'POST')
    expect(JSON.parse((post![1] as RequestInit).body as string)).toMatchObject({ stunde: 3, thema: 'Balladen', fach_id: 2, fehlende_schueler: [22] })
  })

  it('zeigt ungelesene Benachrichtigungen an der Glocke', async () => {
    const fetchMock = apiMock({
      '/status': { version: '0.1.0' },
      '/me': lehrerin,
      '/schulen': [schule],
      '/schulen/1/benachrichtigungen': {
        ungelesen: 1,
        eintraege: [{ id: 5, art: 'vertretung_neu', titel: 'Neue Vertretung: Mo, 07.12., 2. Stunde, 7a Mathematik', text: null, seite: 'meintag', gelesen_am: null, created_at: '2026-12-07T07:00:00Z' }],
      },
    })
    vi.stubGlobal('fetch', fetchMock)
    render(<App />)
    const glocke = await screen.findByRole('button', { name: 'Benachrichtigungen, 1 ungelesen' })
    fireEvent.click(glocke)
    fireEvent.click(await screen.findByText(/Neue Vertretung/))
    await waitFor(() => expect(fetchMock.mock.calls.some(([url]) => url.endsWith('/benachrichtigungen/gelesen'))).toBe(true))
    const gelesen = fetchMock.mock.calls.find(([url]) => url.endsWith('/benachrichtigungen/gelesen'))
    expect(JSON.parse((gelesen![1] as RequestInit).body as string)).toEqual({ ids: [5] })
  })
})
