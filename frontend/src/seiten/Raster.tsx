import { TAGE, type Planstunde, type Schule } from '../api'

/** Wochenraster: Spalten = Tage, Zeilen = Stunden. */
export default function Raster({
  schule,
  stunden,
  inhalt,
}: {
  schule: Schule
  stunden: Planstunde[]
  inhalt: (p: Planstunde) => React.ReactNode
}) {
  const tage = TAGE.slice(0, schule.tage_pro_woche)
  return (
    <table className="raster">
      <thead>
        <tr>
          <th>Std.</th>
          {tage.map((t) => (
            <th key={t}>{t}</th>
          ))}
        </tr>
      </thead>
      <tbody>
        {Array.from({ length: schule.stunden_pro_tag }, (_, i) => i + 1).map((stunde) => (
          <tr key={stunde}>
            <th>{stunde}.</th>
            {tage.map((_, t) => (
              <td key={t}>
                {stunden
                  .filter((p) => p.tag === t + 1 && p.stunde === stunde)
                  .map((p) => (
                    <div key={p.id}>{inhalt(p)}</div>
                  ))}
              </td>
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  )
}
