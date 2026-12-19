import { useState } from 'react'
import { heute, type AbrechnungZeile, type Schule } from '../api'
import { useDaten } from './useDaten'

export default function Abrechnung({ schule }: { schule: Schule }) {
  const [monat, setMonat] = useState(heute().slice(0, 7))
  const { daten, fehler } = useDaten<{ lehrkraefte: AbrechnungZeile[] }>(`/schulen/${schule.id}/abrechnung?monat=${monat}`, {
    lehrkraefte: [],
  })

  function alsCsv() {
    const kopf = 'Kürzel;Name;Soll/Woche;Plan/Woche;Ausgefallen;Zusatzstunden;Saldo'
    const zeilen = daten.lehrkraefte.map((z) =>
      [z.kuerzel, z.name, z.soll_stunden_pro_woche, z.plan_stunden_pro_woche, z.ausgefallen, z.zusatzstunden, z.saldo].join(';'),
    )
    const blob = new Blob([[kopf, ...zeilen].join('\n')], { type: 'text/csv;charset=utf-8' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = `abrechnung-${monat}.csv`
    link.click()
  }

  return (
    <section>
      <h2>Abrechnung Ausfall- und Zusatzstunden</h2>
      <div className="werkzeuge">
        <label>
          Monat <input type="month" value={monat} onChange={(e) => setMonat(e.target.value)} />
        </label>
        <button onClick={alsCsv}>Als CSV herunterladen</button>
      </div>
      {fehler && <p className="fehler">{fehler}</p>}
      <table>
        <thead>
          <tr>
            <th>Kürzel</th>
            <th>Name</th>
            <th>Soll/Woche</th>
            <th>Im Plan/Woche</th>
            <th>Ausgefallen</th>
            <th>Zusatzstunden</th>
            <th>Saldo</th>
          </tr>
        </thead>
        <tbody>
          {daten.lehrkraefte.map((z) => (
            <tr key={z.lehrkraft_id}>
              <td>{z.kuerzel}</td>
              <td>{z.name}</td>
              <td>{z.soll_stunden_pro_woche}</td>
              <td className={z.plan_stunden_pro_woche > z.soll_stunden_pro_woche ? 'warnung' : ''}>{z.plan_stunden_pro_woche}</td>
              <td>{z.ausgefallen}</td>
              <td>{z.zusatzstunden}</td>
              <td>{z.saldo > 0 ? `+${z.saldo}` : z.saldo}</td>
            </tr>
          ))}
        </tbody>
      </table>
      <p className="hinweis">Vertretungen werden nie endgültig gelöscht, damit die Abrechnung nachvollziehbar bleibt.</p>
    </section>
  )
}
