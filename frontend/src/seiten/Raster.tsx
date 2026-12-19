import type { ReactNode } from 'react'
import { TAGE, type Planstunde, type Schule } from '../api'

/** Wochenraster: Spalten = Tage, Zeilen = Stunden. Freie Stunden erscheinen gestrichelt. */
export default function Raster({
  schule,
  stunden,
  inhalt,
}: {
  schule: Schule
  stunden: Planstunde[]
  inhalt: (p: Planstunde) => ReactNode
}) {
  const tage = TAGE.slice(0, schule.tage_pro_woche)
  const stundenNummern = Array.from({ length: schule.stunden_pro_tag }, (_, i) => i + 1)
  return (
    <div className="tabelle-rahmen">
      <div className="raster" role="table" aria-label="Wochenplan" style={{ gridTemplateColumns: `48px repeat(${tage.length}, minmax(0, 1fr))` }}>
        <div role="row" style={{ display: 'contents' }}>
          <span role="columnheader" className="raster-kopf">
            <span className="nebentext">Std.</span>
          </span>
          {tage.map((t) => (
            <span role="columnheader" key={t} className="raster-kopf">
              {t}
            </span>
          ))}
        </div>
        {stundenNummern.map((stunde) => (
          <div role="row" key={stunde} style={{ display: 'contents' }}>
            <span role="rowheader" className="raster-stunde">
              {stunde}.
            </span>
            {tage.map((t, i) => {
              const belegt = stunden.filter((p) => p.tag === i + 1 && p.stunde === stunde)
              return (
                <div role="cell" key={t} className="raster-zelle">
                  {belegt.length === 0 ? <span className="raster-frei" aria-label="frei" /> : belegt.map((p) => <div key={p.id} style={{ display: 'flex', flex: 1 }}>{inhalt(p)}</div>)}
                </div>
              )
            })}
          </div>
        ))}
      </div>
    </div>
  )
}
