import { useState, type FormEvent } from 'react'
import { api, heute, type Fach, type Klasse, type KlassenbuchEintrag, type Schule } from '../api'
import type { Rechte } from '../rechte'
import { Fachpunkt, Karte, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import { useDaten } from './useDaten'

export default function Klassenbuch({ schule, rechte }: { schule: Schule; rechte: Rechte }) {
  const basis = `/schulen/${schule.id}`
  const klassen = useDaten<Klasse[]>(`${basis}/klassen`, [])
  const faecher = useDaten<Fach[]>(`${basis}/faecher`, [])
  const [klasseId, setKlasseId] = useState<number | null>(null)
  const aktiveKlasse = klasseId ?? klassen.daten[0]?.id ?? null
  const eintraege = useDaten<KlassenbuchEintrag[]>(aktiveKlasse ? `${basis}/klassen/${aktiveKlasse}/klassenbuch` : null, [])
  const [fehler, setFehler] = useState<string | null>(null)

  async function speichern(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const fd = new FormData(formular)
    try {
      setFehler(null)
      await api.post(`${basis}/klassen/${aktiveKlasse}/klassenbuch`, {
        datum: fd.get('datum'),
        stunde: Number(fd.get('stunde')),
        fach_id: fd.get('fach_id') ? Number(fd.get('fach_id')) : null,
        thema: fd.get('thema'),
        hausaufgaben: fd.get('hausaufgaben') || null,
        fehlende: fd.get('fehlende') || null,
      })
      formular.reset()
      eintraege.neuLaden()
    } catch (err) {
      setFehler((err as Error).message)
    }
  }

  return (
    <section>
      <Seitenkopf vorzeile="Digitales Klassenbuch" titel="Klassenbuch">
        <select aria-label="Klasse" value={aktiveKlasse ?? ''} onChange={(e) => setKlasseId(Number(e.target.value))}>
          {klassen.daten.map((k) => (
            <option key={k.id} value={k.id}>
              {k.name}
            </option>
          ))}
        </select>
      </Seitenkopf>
      {rechte.darf('klassenbuch.aendern') && (
      <Karte titel="Stunde eintragen">
      <form className="formular-zeile" onSubmit={speichern}>
        <input name="datum" type="date" defaultValue={heute()} aria-label="Datum" required />
        <input name="stunde" type="number" min={1} max={schule.stunden_pro_tag} defaultValue={1} aria-label="Stunde" required />
        <select name="fach_id" aria-label="Fach">
          <option value="">Fach</option>
          {faecher.daten.map((f) => (
            <option key={f.id} value={f.id}>
              {f.kuerzel}
            </option>
          ))}
        </select>
        <input name="thema" placeholder="Thema der Stunde" aria-label="Thema" required />
        <input name="hausaufgaben" placeholder="Hausaufgaben" aria-label="Hausaufgaben" />
        <input name="fehlende" placeholder="Fehlende" aria-label="Fehlende" />
        <button className="primaer">Eintragen</button>
      </form>
      </Karte>
      )}
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      <Karte titel="Einträge" buendig>
      <div className="tabelle-rahmen">
      <table>
        <thead>
          <tr>
            <th>Datum</th>
            <th>Std.</th>
            <th>Fach</th>
            <th>Thema</th>
            <th>Hausaufgaben</th>
            <th>Fehlende</th>
          </tr>
        </thead>
        <tbody>
          {eintraege.daten.map((e) => (
            <tr key={e.id}>
              <td>{new Date(e.datum).toLocaleDateString('de-DE')}</td>
              <td>{e.stunde}</td>
              <td>
                {e.fach && <Fachpunkt fach={e.fach} />}
                {e.fach?.kuerzel}
              </td>
              <td>{e.thema}</td>
              <td>{e.hausaufgaben}</td>
              <td>{e.fehlende}</td>
            </tr>
          ))}
        </tbody>
      </table>
      </div>
      {eintraege.daten.length === 0 && <Leer>Noch keine Einträge für diese Klasse.</Leer>}
      </Karte>
    </section>
  )
}
