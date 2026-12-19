import { useState, type FormEvent } from 'react'
import { api, bestaetigt, type Klasse, type Schueler, type Schule } from '../api'
import { useDaten } from './useDaten'

/** Schülerinnen und Schüler pflegen (Schuladmin, Sekretariat). Später auch per Import aus Untis/CSV (#105). */
export default function SchuelerVerwaltung({ schule }: { schule: Schule }) {
  const basis = `/schulen/${schule.id}`
  const klassen = useDaten<Klasse[]>(`${basis}/klassen`, [])
  const [klasseId, setKlasseId] = useState<number | null>(null)
  const aktiveKlasse = klasseId ?? klassen.daten[0]?.id ?? null
  const schueler = useDaten<Schueler[]>(aktiveKlasse ? `${basis}/schueler?klasse_id=${aktiveKlasse}` : null, [])
  const [fehler, setFehler] = useState<string | null>(null)

  async function ausfuehren(aktion: () => Promise<unknown>) {
    try {
      setFehler(null)
      await aktion()
      schueler.neuLaden()
    } catch (err) {
      setFehler((err as Error).message)
    }
  }

  function anlegen(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const fd = new FormData(formular)
    void ausfuehren(async () => {
      await api.post(`${basis}/schueler`, {
        klasse_id: aktiveKlasse,
        vorname: fd.get('vorname'),
        nachname: fd.get('nachname'),
        kennung: fd.get('kennung') || null,
      })
      formular.reset()
    })
  }

  return (
    <section>
      <h2>Schülerinnen und Schüler</h2>
      <div className="werkzeuge">
        <select aria-label="Klasse" value={aktiveKlasse ?? ''} onChange={(e) => setKlasseId(Number(e.target.value))}>
          {klassen.daten.map((k) => (
            <option key={k.id} value={k.id}>
              {k.name}
            </option>
          ))}
        </select>
      </div>
      {aktiveKlasse && (
        <form className="zeile" onSubmit={anlegen}>
          <input name="vorname" placeholder="Vorname" aria-label="Vorname" required maxLength={100} />
          <input name="nachname" placeholder="Nachname" aria-label="Nachname" required maxLength={100} />
          <input name="kennung" placeholder="Kennung (optional)" aria-label="Kennung" maxLength={50} />
          <button className="primaer">Hinzufügen</button>
        </form>
      )}
      {fehler && <p className="fehler">{fehler}</p>}
      <table>
        <thead>
          <tr>
            <th>Nachname</th>
            <th>Vorname</th>
            <th>Kennung</th>
            <th />
          </tr>
        </thead>
        <tbody>
          {schueler.daten.map((s) => (
            <tr key={s.id}>
              <td>{s.nachname}</td>
              <td>{s.vorname}</td>
              <td>{s.kennung}</td>
              <td>
                <button
                  className="klein"
                  onClick={() =>
                    bestaetigt(`${s.vorname} ${s.nachname} wirklich entfernen?`) && void ausfuehren(() => api.delete(`${basis}/schueler/${s.id}`))
                  }
                >
                  Entfernen
                </button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  )
}
