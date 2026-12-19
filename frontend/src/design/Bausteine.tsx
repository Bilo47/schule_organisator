import type { ReactNode } from 'react'
import { fachFarbe } from './fachfarben'
import { ROLLEN_FARBE } from './rollenfarben'
import { Symbol, type Symbolname } from './Symbole'

/*
 * Wiederverwendbare Bausteine aus dem Design-Mockup.
 * Jede Oberfläche (Verwaltung, Lehrkraft, Schüler-App, Betriebsportal) baut aus diesen Teilen.
 */

/** Seitentitel mit kleiner Vorzeile (Datum, Schuljahr) und Aktionen rechts. */
export function Seitenkopf({ vorzeile, titel, children }: { vorzeile?: ReactNode; titel: string; children?: ReactNode }) {
  return (
    <div className="seitenkopf">
      <div>
        {vorzeile && <p className="seitenkopf-vorzeile">{vorzeile}</p>}
        <h2 className="seitenkopf-titel">{titel}</h2>
      </div>
      {children && <div className="seitenkopf-aktionen">{children}</div>}
    </div>
  )
}

/** Weiße Karte mit Abschnittstitel. Variante "dunkel" für hervorgehobene Kästen (z. B. Automatische Erstellung). */
export function Karte({
  titel,
  aktion,
  children,
  dunkel = false,
  buendig = false,
  className = '',
}: {
  titel?: ReactNode
  aktion?: ReactNode
  children?: ReactNode
  dunkel?: boolean
  /** Inhalt ohne Innenabstand, z. B. für Tabellen bis an den Rand. */
  buendig?: boolean
  className?: string
}) {
  return (
    <section className={`karte ${dunkel ? 'karte-dunkel' : ''} ${buendig ? 'karte-buendig' : ''} ${className}`.trim()}>
      {(titel || aktion) && (
        <div className="karte-kopf">
          {titel && <h3 className="karte-titel">{titel}</h3>}
          {aktion}
        </div>
      )}
      {children}
    </section>
  )
}

export type Ton = 'erfolg' | 'dringend' | 'neutral' | 'primaer' | 'warnung'

/** Kleines rundes Statuskennzeichen: Eingeplant, Offen, Entfällt, Beste Wahl. */
export function Chip({ ton = 'neutral', children }: { ton?: Ton; children: ReactNode }) {
  return <span className={`chip chip-${ton}`}>{children}</span>
}

/** Kennzahl-Kachel: Bezeichnung, große Zahl (Space Grotesk), Zusatzzeile. */
export function Kennzahl({
  bezeichnung,
  wert,
  zusatz,
  ton,
}: {
  bezeichnung: string
  wert: ReactNode
  zusatz?: ReactNode
  ton?: Ton
}) {
  return (
    <div className={`kennzahl ${ton ? `kennzahl-${ton}` : ''}`}>
      <div className="kennzahl-bezeichnung">{bezeichnung}</div>
      <div className="kennzahl-wert">{wert}</div>
      {zusatz && <div className="kennzahl-zusatz">{zusatz}</div>}
    </div>
  )
}

/** Hinweiskasten für Fehler, Warnungen und Erfolg. */
export function Meldung({ ton, titel, children }: { ton: 'fehler' | 'warnung' | 'erfolg' | 'info'; titel?: ReactNode; children?: ReactNode }) {
  return (
    <div className={`meldung meldung-${ton}`} role={ton === 'fehler' ? 'alert' : undefined}>
      {(ton === 'fehler' || ton === 'warnung') && <Symbol name="warnung" groesse={18} />}
      <div>
        {titel && <strong className="meldung-titel">{titel}</strong>}
        {children}
      </div>
    </div>
  )
}

/** Umschalter mit Segmenten (z. B. Klassen · Lehrkräfte · Räume). */
export function Segment<T extends string>({
  optionen,
  wert,
  aendern,
  beschriftung,
}: {
  optionen: { wert: T; text: string }[]
  wert: T
  aendern: (wert: T) => void
  beschriftung: string
}) {
  return (
    <div className="segment" role="group" aria-label={beschriftung}>
      {optionen.map((o) => (
        <button key={o.wert} type="button" aria-pressed={o.wert === wert} onClick={() => aendern(o.wert)}>
          {o.text}
        </button>
      ))}
    </div>
  )
}

/** Eine Zelle im Wochenraster in der Farbe des Fachs. */
export function Stundenzelle({
  fach,
  titel,
  zeile,
  vertretung = false,
}: {
  fach: { kuerzel?: string; name?: string }
  titel: ReactNode
  zeile?: ReactNode
  /** Koralle umrandet mit „V“-Marke. */
  vertretung?: boolean
}) {
  const farbe = fachFarbe(fach)
  return (
    <div
      className={`stundenzelle ${vertretung ? 'stundenzelle-vertretung' : ''}`}
      style={{ background: farbe.flaeche, color: farbe.text, ['--akzent' as string]: farbe.akzent }}
    >
      <div className="stundenzelle-titel">
        {titel}
        {vertretung && (
          <span className="stundenzelle-marke" title="Vertretung">
            V
          </span>
        )}
      </div>
      {zeile && <div className="stundenzelle-zeile">{zeile}</div>}
    </div>
  )
}

/** Farbpunkt eines Fachs (in Tabellen vor dem Fachnamen). */
export function Fachpunkt({ fach }: { fach: { kuerzel?: string; name?: string } }) {
  return <span className="fachpunkt" style={{ background: fachFarbe(fach).akzent }} aria-hidden="true" />
}

export function RollenBadge({ rolle, children }: { rolle: string; children: ReactNode }) {
  return (
    <span className={`rollen-badge rolle-${ROLLEN_FARBE[rolle] ?? 'gast'}`}>
      <span className="rollen-punkt" aria-hidden="true" />
      {children}
    </span>
  )
}

/** Runder Kreis mit Initialen. */
export function Avatar({ name, rolle }: { name: string; rolle?: string }) {
  const initialen = name
    .split(/\s+/)
    .filter((t) => t && !t.endsWith('.'))
    .map((t) => t[0])
    .slice(0, 2)
    .join('')
    .toUpperCase()
  return (
    <span className={`avatar rolle-${rolle ? (ROLLEN_FARBE[rolle] ?? 'gast') : 'verwaltung'}`} aria-hidden="true">
      {initialen || '?'}
    </span>
  )
}

/** Eintrag der Seitenleiste mit Symbol und optionaler Zahl (z. B. offene Vertretungen). */
export function NavEintrag({
  symbol,
  text,
  aktiv,
  zahl,
  onClick,
}: {
  symbol: Symbolname
  text: string
  aktiv: boolean
  zahl?: number
  onClick: () => void
}) {
  return (
    <button type="button" className="nav-eintrag" aria-current={aktiv ? 'page' : undefined} onClick={onClick}>
      <Symbol name={symbol} />
      <span>{text}</span>
      {zahl ? <span className="nav-zahl">{zahl}</span> : null}
    </button>
  )
}

/** Leerer Zustand in einer Karte. */
export function Leer({ children }: { children: ReactNode }) {
  return <p className="leer">{children}</p>
}
