import { useState, type FormEvent } from 'react'
import { api, heute, type Fach, type Klasse, type KlassenbuchEintrag, type Schueler, type Schule } from '../api'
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
  // Fehlende werden aus der Klassenliste angekreuzt, ohne Grund und ohne Freitext (#121).
  const schueler = useDaten<Schueler[]>(aktiveKlasse ? `${basis}/schueler?klasse_id=${aktiveKlasse}` : null, [])
  const darfEntschuldigen = rechte.darf('fehlzeiten.aendern')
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
        fehlende_schueler: fd.getAll('fehlende_schueler').map(Number),
      })
      formular.reset()
      eintraege.neuLaden()
    } catch (err) {
      setFehler((err as Error).message)
    }
  }

  async function entschuldigen(fehlzeitId: number, entschuldigt: boolean) {
    try {
      setFehler(null)
      await api.put(`${basis}/fehlzeiten/${fehlzeitId}`, { entschuldigt })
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
        <fieldset className="fehlende">
          <legend>Fehlende (kein Grund eintragen)</legend>
          {schueler.daten.length === 0 && <span className="nebentext">Keine Schüler in dieser Klasse angelegt.</span>}
          {schueler.daten.map((s) => (
            <label key={s.id}>
              <input type="checkbox" name="fehlende_schueler" value={s.id} /> {s.vorname} {s.nachname}
            </label>
          ))}
        </fieldset>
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
              <td>
                {e.fehlzeiten.map((f) => (
                  <div key={f.id}>
                    {f.schueler.vorname} {f.schueler.nachname}{' '}
                    {darfEntschuldigen ? (
                      <label className="nebentext">
                        <input type="checkbox" checked={f.entschuldigt} onChange={(ev) => void entschuldigen(f.id, ev.target.checked)} />{' '}
                        entschuldigt
                      </label>
                    ) : (
                      f.entschuldigt && <span className="nebentext">(entschuldigt)</span>
                    )}
                  </div>
                ))}
              </td>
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
