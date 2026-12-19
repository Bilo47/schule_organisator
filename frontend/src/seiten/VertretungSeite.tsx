import { useState, type FormEvent } from 'react'
import { Avatar, Chip, Fachpunkt, Karte, Kennzahl, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import { Symbol } from '../design/Symbole'
import { api, bestaetigt, heute, type Abwesenheit, type Bedarf, type Lehrkraft, type Schule } from '../api'
import type { Rechte } from '../rechte'
import { useDaten } from './useDaten'

// Gründe für Abwesenheiten werden bewusst nicht erfasst (Datenschutz: Gesundheitsdaten).
export default function VertretungSeite({ schule, rechte }: { schule: Schule; rechte: Rechte }) {
  const basis = `/schulen/${schule.id}`
  const [datum, setDatum] = useState(heute())
  const [fehler, setFehler] = useState<string | null>(null)
  const darfMelden = rechte.darf('abwesenheit.melden')
  const darfRegeln = rechte.darf('vertretung.aendern')
  // Lehrkräfte melden nur sich selbst und sehen die Liste aller Kolleginnen und Kollegen nicht.
  const lehrkraefte = useDaten<Lehrkraft[]>(darfMelden && !rechte.nurLehrkraft ? `${basis}/lehrkraefte` : null, [])
  const abwesenheiten = useDaten<Abwesenheit[]>(`${basis}/abwesenheiten?datum=${datum}`, [])
  const bedarf = useDaten<Bedarf[]>(`${basis}/vertretungsplan?datum=${datum}`, [])

  async function ausfuehren(aktion: () => Promise<unknown>) {
    try {
      setFehler(null)
      await aktion()
      abwesenheiten.neuLaden()
      bedarf.neuLaden()
    } catch (e) {
      setFehler((e as Error).message)
    }
  }

  function abwesenheitMelden(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    ausfuehren(() =>
      api.post(`${basis}/abwesenheiten`, {
        lehrkraft_id: rechte.nurLehrkraft ? rechte.lehrkraftId : Number(fd.get('lehrkraft_id')),
        von: fd.get('von'),
        bis: fd.get('bis'),
      }),
    )
  }

  const regeln = (planstundeId: number, art: 'vertretung' | 'ausfall', lehrkraftId?: number) =>
    ausfuehren(() =>
      api.post(`${basis}/vertretungen`, { planstunde_id: planstundeId, datum, art, vertretung_lehrkraft_id: lehrkraftId ?? null }),
    )

  const offen = bedarf.daten.filter((b) => !b.vertretung).length
  const tagText = new Date(`${datum}T12:00:00`).toLocaleDateString('de-DE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
  const darfFormular = darfMelden && (rechte.lehrkraftId !== null || !rechte.nurLehrkraft)

  return (
    <section>
      <Seitenkopf vorzeile={tagText} titel="Vertretungsplan">
        <label className="feld" style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
          Datum <input type="date" value={datum} onChange={(e) => setDatum(e.target.value)} />
        </label>
      </Seitenkopf>

      <div className="kennzahlen">
        <Kennzahl bezeichnung="Betroffene Stunden" wert={bedarf.daten.length} />
        <Kennzahl
          bezeichnung="Noch offen"
          wert={offen}
          zusatz={offen > 0 ? 'Vorschlag wählen' : 'alles geregelt'}
          ton={offen > 0 ? 'dringend' : 'erfolg'}
        />
        <Kennzahl bezeichnung="Lehrkräfte abwesend" wert={abwesenheiten.daten.length} />
      </div>
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}

      <div className="spalten">
        <Karte titel="Betroffene Stunden" buendig>
          {bedarf.daten.length === 0 ? (
            <Leer>Keine Stunden zu vertreten.</Leer>
          ) : (
            <div className="tabelle-rahmen">
              <table className="kompakt">
                <thead>
                  <tr>
                    <th>Std.</th>
                    <th>Klasse</th>
                    <th>Fach</th>
                    <th>Fehlt</th>
                    <th>Raum</th>
                    <th>Vertretung</th>
                  </tr>
                </thead>
                <tbody>
                  {bedarf.daten.map(({ planstunde: p, vertretung: v, vorschlaege }) => (
                    <tr key={p.id}>
                      <td>
                        <b>{p.stunde}</b>
                      </td>
                      <td>{p.unterricht.klasse.name}</td>
                      <td>
                        <Fachpunkt fach={p.unterricht.fach} />
                        {p.unterricht.fach.name}
                      </td>
                      <td>{p.unterricht.lehrkraft.kuerzel}</td>
                      <td>{p.raum?.name ?? '–'}</td>
                      <td>
                        {v ? (
                          <div className="vorschlaege" style={{ alignItems: 'center' }}>
                            {v.art === 'ausfall' ? (
                              <Chip>Entfällt</Chip>
                            ) : (
                              <Chip ton="erfolg">Vertretung: {v.vertretung_lehrkraft?.kuerzel}</Chip>
                            )}
                            {v.benachrichtigt_am && <span className="nebentext">Klasse benachrichtigt</span>}
                            {darfRegeln && (
                              <button
                                className="klein leise"
                                onClick={() =>
                                  bestaetigt('Vertretung zurücknehmen? Die Klasse wurde eventuell schon benachrichtigt.') &&
                                  ausfuehren(() => api.delete(`${basis}/vertretungen/${v.id}`))
                                }
                              >
                                Zurücknehmen
                              </button>
                            )}
                          </div>
                        ) : !darfRegeln ? (
                          <Chip ton="dringend">Noch nicht geregelt</Chip>
                        ) : (
                          <div className="vorschlaege">
                            {vorschlaege.map((s, i) => (
                              <button
                                key={s.lehrkraft_id}
                                className={`klein ${i === 0 ? 'primaer' : ''}`}
                                onClick={() => regeln(p.id, 'vertretung', s.lehrkraft_id)}
                                title={`${s.name}: ${s.zusatzstunden_im_monat} Zusatzstunden in diesem Monat`}
                              >
                                {s.kuerzel}
                                {s.hat_fach ? ' ✓ Fach' : ''} · {s.zusatzstunden_im_monat} Zusatzstd.
                              </button>
                            ))}
                            {vorschlaege.length === 0 && <Chip ton="dringend">Niemand frei</Chip>}
                            <button className="klein" onClick={() => regeln(p.id, 'ausfall')}>
                              Ausfallen lassen
                            </button>
                          </div>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Karte>

        <aside>
          {darfFormular && (
            <Karte titel={rechte.nurLehrkraft ? 'Mich abwesend melden' : 'Abwesenheit melden'}>
              <form className="formular-spalte" onSubmit={abwesenheitMelden}>
                {!rechte.nurLehrkraft && (
                  <label className="feld">
                    Lehrkraft
                    <select name="lehrkraft_id" aria-label="Lehrkraft" required>
                      {lehrkraefte.daten.map((l) => (
                        <option key={l.id} value={l.id}>
                          {l.kuerzel} – {l.vorname} {l.nachname}
                        </option>
                      ))}
                    </select>
                  </label>
                )}
                <div className="zwei">
                  <label className="feld">
                    Von
                    <input name="von" type="date" defaultValue={datum} aria-label="von" required />
                  </label>
                  <label className="feld">
                    Bis
                    <input name="bis" type="date" defaultValue={datum} aria-label="bis" required />
                  </label>
                </div>
                <button className="primaer">Melden</button>
                <p className="nebentext" style={{ margin: 0 }}>
                  Ein Grund wird bewusst nicht abgefragt.
                </p>
              </form>
            </Karte>
          )}

          <Karte titel="Abwesend">
            {abwesenheiten.daten.length === 0 ? (
              <Leer>Heute niemand abwesend.</Leer>
            ) : (
              <ul className="personenliste">
                {abwesenheiten.daten.map((a) => (
                  <li key={a.id}>
                    <Avatar name={`${a.lehrkraft.vorname} ${a.lehrkraft.nachname}`} rolle="lehrkraft" />
                    <div>
                      <div className="person-name">
                        {a.lehrkraft.vorname} {a.lehrkraft.nachname}
                      </div>
                      <div className="nebentext">
                        {a.lehrkraft.kuerzel} · bis {new Date(a.bis).toLocaleDateString('de-DE')}
                      </div>
                    </div>
                    {darfMelden && (!rechte.nurLehrkraft || a.lehrkraft.id === rechte.lehrkraftId) && (
                      <button
                        className="klein leise symbol"
                        onClick={() =>
                          bestaetigt(`Abwesenheit von ${a.lehrkraft.kuerzel} löschen?`) &&
                          ausfuehren(() => api.delete(`${basis}/abwesenheiten/${a.id}`))
                        }
                        aria-label={`Abwesenheit ${a.lehrkraft.kuerzel} löschen`}
                        title="Löschen"
                      >
                        <Symbol name="kreuz" groesse={16} />
                      </button>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </Karte>
        </aside>
      </div>
    </section>
  )
}
