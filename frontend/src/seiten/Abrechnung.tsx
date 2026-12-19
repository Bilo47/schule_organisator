import { useState } from 'react'
import { heute, type AbrechnungZeile, type Schule } from '../api'
import { Karte, Kennzahl, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import { Symbol } from '../design/Symbole'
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

  const summe = (feld: 'ausgefallen' | 'zusatzstunden') => daten.lehrkraefte.reduce((s, z) => s + z[feld], 0)

  return (
    <section>
      <Seitenkopf vorzeile="Ausfall- und Zusatzstunden je Lehrkraft" titel="Abrechnung">
        <input type="month" aria-label="Monat" value={monat} onChange={(e) => setMonat(e.target.value)} />
        <button onClick={alsCsv}>
          <Symbol name="herunterladen" groesse={18} />
          Als CSV herunterladen
        </button>
      </Seitenkopf>
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      <div className="kennzahlen">
        <Kennzahl bezeichnung="Lehrkräfte" wert={daten.lehrkraefte.length} />
        <Kennzahl bezeichnung="Ausgefallene Stunden" wert={summe('ausgefallen')} zusatz="im gewählten Monat" />
        <Kennzahl bezeichnung="Zusatzstunden" wert={summe('zusatzstunden')} zusatz="durch Vertretungen" />
      </div>
      <Karte titel="Übersicht" buendig>
      <div className="tabelle-rahmen">
      <table>
        <thead>
          <tr>
            <th>Kürzel</th>
            <th>Name</th>
            <th className="zahl">Soll/Woche</th>
            <th className="zahl">Im Plan/Woche</th>
            <th className="zahl">Ausgefallen</th>
            <th className="zahl">Zusatzstunden</th>
            <th className="zahl">Saldo</th>
          </tr>
        </thead>
        <tbody>
          {daten.lehrkraefte.map((z) => (
            <tr key={z.lehrkraft_id}>
              <td>{z.kuerzel}</td>
              <td>{z.name}</td>
              <td className="zahl">{z.soll_stunden_pro_woche}</td>
              <td className="zahl" style={z.plan_stunden_pro_woche > z.soll_stunden_pro_woche ? { color: 'var(--dringend-text)', fontWeight: 600 } : undefined}>
                {z.plan_stunden_pro_woche}
              </td>
              <td className="zahl">{z.ausgefallen}</td>
              <td className="zahl">{z.zusatzstunden}</td>
              <td className="zahl">
                <b style={{ color: z.saldo > 0 ? 'var(--erfolg)' : z.saldo < 0 ? 'var(--dringend-text)' : undefined }}>
                  {z.saldo > 0 ? `+${z.saldo}` : z.saldo}
                </b>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      </div>
      {daten.lehrkraefte.length === 0 && <Leer>Keine Daten für diesen Monat.</Leer>}
      </Karte>
      <p className="nebentext">Vertretungen werden nie endgültig gelöscht, damit die Abrechnung nachvollziehbar bleibt.</p>
    </section>
  )
}
