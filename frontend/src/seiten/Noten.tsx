import { useState, type FormEvent } from 'react'
import { api, bestaetigt, heute, NOTENARTEN, type Klasse, type Note, type Schueler, type Schule, type Unterricht } from '../api'
import { Chip, Fachpunkt, Karte, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import type { Rechte } from '../rechte'
import { useDaten } from './useDaten'

/** Noten erfassen und freigeben (#111). Schüler sehen eine Note erst nach der Freigabe. */
export default function Noten({ schule, rechte }: { schule: Schule; rechte: Rechte }) {
  const basis = `/schulen/${schule.id}`
  const darfAendern = rechte.darf('noten.aendern')
  const klassen = useDaten<Klasse[]>(`${basis}/klassen`, [])
  const unterrichte = useDaten<Unterricht[]>(darfAendern ? `${basis}/unterrichte` : null, [])
  // Lehrkräfte sehen zuerst die Klassen, die sie selbst unterrichten.
  const eigeneKlassen = new Set(unterrichte.daten.filter((u) => u.lehrkraft.id === rechte.lehrkraftId).map((u) => u.klasse.id))
  const klassenListe = darfAendern && eigeneKlassen.size > 0 ? klassen.daten.filter((k) => eigeneKlassen.has(k.id)) : klassen.daten
  const [klasseId, setKlasseId] = useState<number | null>(null)
  const aktiveKlasse = klasseId ?? klassenListe[0]?.id ?? null
  const schueler = useDaten<Schueler[]>(aktiveKlasse ? `${basis}/schueler?klasse_id=${aktiveKlasse}` : null, [])
  const noten = useDaten<Note[]>(aktiveKlasse ? `${basis}/klassen/${aktiveKlasse}/noten` : null, [])
  const meineFaecher = unterrichte.daten.filter((u) => u.lehrkraft.id === rechte.lehrkraftId && u.klasse.id === aktiveKlasse).map((u) => u.fach)
  const [fehler, setFehler] = useState<string | null>(null)

  async function ausfuehren(aktion: () => Promise<unknown>) {
    try {
      setFehler(null)
      await aktion()
      noten.neuLaden()
    } catch (err) {
      setFehler((err as Error).message)
    }
  }

  function eintragen(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const fd = new FormData(formular)
    void ausfuehren(async () => {
      await api.post(`${basis}/klassen/${aktiveKlasse}/noten`, {
        schueler_id: Number(fd.get('schueler_id')),
        fach_id: Number(fd.get('fach_id')),
        art: fd.get('art'),
        bezeichnung: fd.get('bezeichnung'),
        note: Number(fd.get('note')),
        datum: fd.get('datum'),
        freigegeben: fd.get('freigegeben') === 'on',
      })
      formular.reset()
    })
  }

  return (
    <section>
      <Seitenkopf vorzeile="Schüler sehen eine Note erst nach der Freigabe" titel="Noten">
        <select aria-label="Klasse" value={aktiveKlasse ?? ''} onChange={(e) => setKlasseId(Number(e.target.value))}>
          {klassenListe.map((k) => (
            <option key={k.id} value={k.id}>
              {k.name}
            </option>
          ))}
        </select>
      </Seitenkopf>
      {darfAendern && meineFaecher.length > 0 && (
        <Karte titel="Note eintragen">
        <form className="formular-zeile" onSubmit={eintragen}>
          <select name="schueler_id" aria-label="Schüler" required>
            {schueler.daten.map((s) => (
              <option key={s.id} value={s.id}>
                {s.nachname}, {s.vorname}
              </option>
            ))}
          </select>
          <select name="fach_id" aria-label="Fach" required>
            {meineFaecher.map((f) => (
              <option key={f.id} value={f.id}>
                {f.kuerzel}
              </option>
            ))}
          </select>
          <select name="art" aria-label="Art">
            {Object.entries(NOTENARTEN).map(([wert, text]) => (
              <option key={wert} value={wert}>
                {text}
              </option>
            ))}
          </select>
          <input name="bezeichnung" placeholder="z. B. Klassenarbeit 2" aria-label="Bezeichnung" required maxLength={100} />
          <input name="note" type="number" min={1} max={6} aria-label="Note" required />
          <input name="datum" type="date" defaultValue={heute()} aria-label="Datum" required />
          <label>
            <input name="freigegeben" type="checkbox" /> sofort freigeben
          </label>
          <button className="primaer">Eintragen</button>
        </form>
        </Karte>
      )}
      {darfAendern && meineFaecher.length === 0 && aktiveKlasse && (
        <Meldung ton="info">Sie unterrichten diese Klasse laut Stundentafel nicht und können hier keine Noten eintragen.</Meldung>
      )}
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      {noten.fehler && <Meldung ton="fehler">{noten.fehler}</Meldung>}
      <Karte titel="Eingetragene Noten" buendig>
      <div className="tabelle-rahmen">
      <table>
        <thead>
          <tr>
            <th>Datum</th>
            <th>Schüler</th>
            <th>Fach</th>
            <th>Leistung</th>
            <th>Note</th>
            <th>Freigabe</th>
            {darfAendern && <th />}
          </tr>
        </thead>
        <tbody>
          {noten.daten.map((n) => {
            const eigene = n.lehrkraft_id !== null && n.lehrkraft_id === rechte.lehrkraftId
            return (
              <tr key={n.id}>
                <td>{new Date(n.datum).toLocaleDateString('de-DE')}</td>
                <td>
                  {n.schueler.nachname}, {n.schueler.vorname}
                </td>
                <td>
                  <Fachpunkt fach={n.fach} />
                  {n.fach.kuerzel}
                </td>
                <td>
                  {n.bezeichnung} <span className="nebentext">({NOTENARTEN[n.art] ?? n.art})</span>
                </td>
                <td>{n.note}</td>
                <td>
                  {n.freigegeben_am ? (
                    <Chip ton="erfolg">freigegeben am {new Date(n.freigegeben_am).toLocaleDateString('de-DE')}</Chip>
                  ) : (
                    <Chip>nicht freigegeben</Chip>
                  )}
                </td>
                {darfAendern && (
                  <td>
                    {eigene && (
                      <>
                        <button
                          className="klein leise"
                          onClick={() => void ausfuehren(() => api.put(`${basis}/noten/${n.id}`, { freigegeben: !n.freigegeben_am }))}
                        >
                          {n.freigegeben_am ? 'Freigabe zurücknehmen' : 'Freigeben'}
                        </button>{' '}
                        <button
                          className="klein leise"
                          onClick={() => bestaetigt('Diese Note wirklich löschen?') && void ausfuehren(() => api.delete(`${basis}/noten/${n.id}`))}
                        >
                          Löschen
                        </button>
                      </>
                    )}
                  </td>
                )}
              </tr>
            )
          })}
        </tbody>
      </table>
      </div>
      {noten.daten.length === 0 && <Leer>Noch keine Noten eingetragen.</Leer>}
      </Karte>
    </section>
  )
}
