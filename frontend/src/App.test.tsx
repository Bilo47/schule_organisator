import { fireEvent, render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import App from './App'

const schule = { id: 1, name: 'Demo-Schule', tage_pro_woche: 5, stunden_pro_tag: 8 }
const planer = { benutzername: 'planer', name: 'Paula Planer', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'stundenplaner', lehrkraft_id: null }] }
const lehrerin = { benutzername: 'lehrkraft', name: 'Clara Weber', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'lehrkraft', lehrkraft_id: 3 }] }

function antwort(daten: unknown) {
  return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve(daten) })
}

/** Simuliert die Laravel-API anhand der aufgerufenen Adresse. */
function apiMock(routen: Record<string, unknown>) {
  return vi.fn((url: string) => {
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
    expect(await screen.findByText(/Plan ohne Konflikte erstellt in 9 Sekunden/)).toBeInTheDocument()
    expect(await screen.findByText('Mathematik')).toBeInTheDocument()
    expect(screen.getByText('WEB · A101')).toBeInTheDocument()
  })
})
