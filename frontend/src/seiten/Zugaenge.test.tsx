import { fireEvent, render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import Zugaenge from './Zugaenge'
import SchuelerVerwaltung from './SchuelerVerwaltung'
import { rechteAn, type Ich } from '../rechte'

const schule = { id: 1, name: 'Demo', tage_pro_woche: 5, stunden_pro_tag: 8 }
const admin: Ich = { benutzername: 'admin', name: null, betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'schuladmin', lehrkraft_id: null }] }
const zugaenge = [
  { id: 1, benutzername: 'lehrkraft', rolle: 'lehrkraft', lehrkraft: { id: 3, kuerzel: 'WEB' }, schueler: null },
  { id: 2, benutzername: 'schueler', rolle: 'schueler', lehrkraft: null, schueler: { id: 1, vorname: 'Lara', nachname: 'Brandt', klasse_id: 1 } },
]

function antwort(daten: unknown) {
  return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve(daten) })
}

describe('Zugänge und Import', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('listet Zugänge mit Verknüpfung und bietet bei Schüler die Klassenauswahl', async () => {
    vi.stubGlobal('fetch', vi.fn((url: string) => {
      const pfad = url.replace(/^\/api/, '').split('?')[0]
      if (pfad === '/schulen/1/zugaenge') return antwort(zugaenge)
      if (pfad === '/schulen/1/klassen') return antwort([{ id: 1, name: 'FI24a', benachrichtigung_email: null }])
      return antwort([])
    }))
    render(<Zugaenge schule={schule} rechte={rechteAn(admin, 1)} />)
    expect(await screen.findByText('Lara Brandt (FI24a)')).toBeInTheDocument()
    expect(screen.getByText('Lehrkraft WEB')).toBeInTheDocument()
    expect(screen.queryByLabelText('Schüler')).not.toBeInTheDocument()
    fireEvent.change(screen.getByLabelText('Rolle'), { target: { value: 'schueler' } })
    expect(screen.getByLabelText('Schüler')).toBeInTheDocument()
  })

  it('prüft eine CSV-Datei erst im Probelauf und importiert dann', async () => {
    const ergebnis = { probelauf: true, neu: 1, aktualisiert: 0, unveraendert: 0, logins: 1,
      zeilen: [{ zeile: 2, nachname: 'Brandt', vorname: 'Lara', klasse: 'FI24a', aktion: 'neu', benutzername: 'lara' }] }
    const fetchMock = vi.fn((url: string, init?: RequestInit) => {
      if (url.includes('schueler-import')) {
        const probelauf = JSON.parse(String(init?.body)).probelauf
        return antwort({ ...ergebnis, probelauf })
      }
      return antwort(url.includes('/klassen') ? [{ id: 1, name: 'FI24a', benachrichtigung_email: null }] : [])
    })
    vi.stubGlobal('fetch', fetchMock)
    render(<SchuelerVerwaltung schule={schule} />)
    const datei = new File(['Nachname;Vorname;Klasse;Benutzername\nBrandt;Lara;FI24a;lara\n'], 'liste.csv', { type: 'text/csv' })
    fireEvent.change(screen.getByLabelText('CSV-Datei'), { target: { files: [datei] } })
    const pruefen = screen.getByRole('button', { name: 'Prüfen' })
    await vi.waitFor(() => expect(pruefen).toBeEnabled())
    fireEvent.click(pruefen)
    expect(await screen.findByText(/1 neu, 0 aktualisiert/)).toBeInTheDocument()
    expect(screen.getByText('Es wurde noch nichts gespeichert.', { exact: false })).toBeInTheDocument()
    fireEvent.click(screen.getByRole('button', { name: 'Jetzt importieren' }))
    expect(await screen.findByText('Import abgeschlossen')).toBeInTheDocument()
  })
})
