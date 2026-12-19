import { useCallback, useEffect, useRef, useState } from 'react'
import { Leer } from '../design/Bausteine'
import { Symbol } from '../design/Symbole'
import { api, type Benachrichtigung } from '../api'
import { uhrzeit } from './zeit'

type Antwort = { ungelesen: number; eintraege: Benachrichtigung[] }

// Alle 60 Sekunden nachsehen reicht: Vertretungen ändern sich nicht im Sekundentakt,
// und tausende offene Browser erzeugen so nur wenig Last.
const ABSTAND_MS = 60_000

function wann(iso: string): string {
  const d = new Date(iso)
  const heute = new Date()
  return d.toDateString() === heute.toDateString()
    ? uhrzeit(iso)
    : d.toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit' })
}

/** Glocke oben rechts mit Zahl der ungelesenen Benachrichtigungen und aufklappbarer Liste. */
export default function Glocke({ schuleId, oeffne }: { schuleId: number; oeffne: (seite: string) => void }) {
  const [daten, setDaten] = useState<Antwort>({ ungelesen: 0, eintraege: [] })
  const [offen, setOffen] = useState(false)
  const rahmen = useRef<HTMLDivElement>(null)
  const pfad = `/schulen/${schuleId}/benachrichtigungen`

  const laden = useCallback(() => {
    api.get<Antwort>(pfad).then(setDaten).catch(() => {})
  }, [pfad])

  useEffect(() => {
    laden()
    const timer = window.setInterval(() => document.visibilityState === 'visible' && laden(), ABSTAND_MS)
    return () => window.clearInterval(timer)
  }, [laden])

  // Schließen bei Klick daneben oder Escape.
  useEffect(() => {
    if (!offen) return
    const klick = (e: MouseEvent) => rahmen.current && !rahmen.current.contains(e.target as Node) && setOffen(false)
    const taste = (e: KeyboardEvent) => e.key === 'Escape' && setOffen(false)
    document.addEventListener('mousedown', klick)
    document.addEventListener('keydown', taste)
    return () => {
      document.removeEventListener('mousedown', klick)
      document.removeEventListener('keydown', taste)
    }
  }, [offen])

  async function gelesen(ids?: number[]) {
    await api.post(`${pfad}/gelesen`, ids ? { ids } : {}).catch(() => {})
    laden()
  }

  function anklicken(b: Benachrichtigung) {
    if (!b.gelesen_am) gelesen([b.id])
    if (b.seite) oeffne(b.seite)
    setOffen(false)
  }

  return (
    <div className="glocke" ref={rahmen}>
      <button
        type="button"
        className="symbol glocke-knopf"
        aria-label={daten.ungelesen > 0 ? `Benachrichtigungen, ${daten.ungelesen} ungelesen` : 'Benachrichtigungen'}
        aria-expanded={offen}
        onClick={() => {
          setOffen(!offen)
          if (!offen) laden()
        }}
      >
        <Symbol name="glocke" />
        {daten.ungelesen > 0 && <span className="glocke-zahl">{daten.ungelesen > 9 ? '9+' : daten.ungelesen}</span>}
      </button>

      {offen && (
        <div className="glocke-liste" role="dialog" aria-label="Benachrichtigungen">
          <div className="glocke-kopf">
            <strong>Benachrichtigungen</strong>
            {daten.ungelesen > 0 && (
              <button type="button" className="link" onClick={() => gelesen()}>
                Alle gelesen
              </button>
            )}
          </div>
          {daten.eintraege.length === 0 ? (
            <Leer>Keine Benachrichtigungen.</Leer>
          ) : (
            <ul>
              {daten.eintraege.map((b) => (
                <li key={b.id}>
                  <button type="button" className={`glocke-eintrag ${b.gelesen_am ? '' : 'ungelesen'}`} onClick={() => anklicken(b)}>
                    <span className="glocke-punkt" aria-hidden="true" />
                    <span>
                      <b>{b.titel}</b>
                      {b.text && <span className="nebentext">{b.text}</span>}
                    </span>
                    <time className="nebentext" dateTime={b.created_at}>
                      {wann(b.created_at)}
                    </time>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </div>
  )
}
