import { Avatar, Chip, Fachpunkt, Karte, Kennzahl, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import type { Schule, Uebersicht as UebersichtDaten } from '../api'
import type { Rechte } from '../rechte'
import { useDaten } from './useDaten'
import { gruss, heuteOrt, tagLang, uhrzeit, vonBis } from './zeit'

const LEER: UebersichtDaten | null = null

/**
 * Startseite der Verwaltung (Design-Mockup „Übersicht“): Kennzahlen, Vertretungen heute,
 * Aufgaben, Abwesende und automatisch versendete Nachrichten.
 */
export default function Uebersicht({
  schule,
  rechte,
  name,
  oeffne,
}: {
  schule: Schule
  rechte: Rechte
  name: string
  oeffne: (seite: string) => void
}) {
  const datum = heuteOrt()
  const { daten, fehler } = useDaten(`/schulen/${schule.id}/uebersicht?datum=${datum}`, LEER)

  return (
    <section>
      <Seitenkopf vorzeile={tagLang(datum)} titel={`${gruss()}, ${name}`}>
        {rechte.darf('abwesenheit.melden') && (
          <button className="primaer" onClick={() => oeffne('vertretung')}>
            Abwesenheit melden
          </button>
        )}
      </Seitenkopf>
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      {daten && <Inhalt daten={daten} oeffne={oeffne} />}
    </section>
  )
}

function Inhalt({ daten, oeffne }: { daten: UebersichtDaten; oeffne: (seite: string) => void }) {
  const k = daten.kennzahlen
  const plan = daten.stundenplan
  const quote = (q: number) => `${q.toLocaleString('de-DE', { maximumFractionDigits: 1 })} %`
  const differenz = k.ausfallquote !== null && k.ausfallquote_vorwoche !== null ? k.ausfallquote - k.ausfallquote_vorwoche : null

  return (
    <>
      <div className="kennzahlen kennzahlen-vier">
        <Kennzahl
          bezeichnung="Vertretungen heute"
          wert={k.vertretungen}
          zusatz={k.vertretungen === 0 ? 'keine nötig' : k.offen > 0 ? `${k.offen} noch offen` : 'alle geregelt'}
          ton={k.offen > 0 ? 'dringend' : undefined}
        />
        <Kennzahl bezeichnung="Lehrkräfte abwesend" wert={k.abwesend} zusatz={`von ${k.lehrkraefte}`} />
        <Kennzahl
          bezeichnung="Ausfallquote Woche"
          wert={k.ausfallquote === null ? '–' : quote(k.ausfallquote)}
          zusatz={
            differenz === null
              ? 'noch kein aktiver Plan'
              : differenz === 0
                ? 'wie Vorwoche'
                : `${quote(Math.abs(differenz)).replace(' %', '')} Punkte ${differenz < 0 ? 'besser' : 'schlechter'} als Vorwoche`
          }
          ton={differenz !== null && differenz < 0 ? 'erfolg' : differenz !== null && differenz > 0 ? 'dringend' : undefined}
        />
        <Kennzahl
          bezeichnung="Stundenplan"
          wert={plan.aktiv ? (plan.aktiv.machbar ? 'Konfliktfrei' : 'Mit Konflikten') : plan.berechnung_laeuft ? 'Wird erstellt' : 'Kein Plan'}
          zusatz={
            plan.aktiv?.erstellt_am
              ? `Erstellt am ${new Date(plan.aktiv.erstellt_am).toLocaleDateString('de-DE', { day: 'numeric', month: 'long' })}`
              : 'noch nicht aktiviert'
          }
          ton={plan.aktiv?.machbar ? 'erfolg' : 'dringend'}
        />
      </div>

      <div className="spalten">
        <Karte
          titel="Vertretungen heute"
          aktion={
            <button className="link" onClick={() => oeffne('vertretung')}>
              Alle anzeigen
            </button>
          }
          buendig
        >
          {daten.vertretungen.length === 0 ? (
            <Leer>Heute fällt nichts aus. Keine Vertretungen nötig.</Leer>
          ) : (
            <div className="tabelle-rahmen">
              <table className="kompakt">
                <thead>
                  <tr>
                    <th>Std.</th>
                    <th>Klasse</th>
                    <th>Fach</th>
                    <th>Fehlt</th>
                    <th>Vertretung</th>
                    <th>Raum</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  {daten.vertretungen.map(({ planstunde: p, vertretung: v }) => {
                    const lk = p.unterricht.lehrkraft
                    return (
                      <tr key={p.id}>
                        <td>
                          <b>{p.stunde}</b>
                        </td>
                        <td>{p.unterricht.klasse.name}</td>
                        <td>
                          <Fachpunkt fach={p.unterricht.fach} />
                          {p.unterricht.fach.name}
                        </td>
                        <td>
                          {lk.vorname} {lk.nachname}
                        </td>
                        <td>
                          {!v ? (
                            <span className="text-dringend">Noch offen</span>
                          ) : v.art === 'ausfall' ? (
                            'Entfällt'
                          ) : (
                            `${v.vertretung_lehrkraft?.vorname} ${v.vertretung_lehrkraft?.nachname}`
                          )}
                        </td>
                        <td>{v?.art === 'ausfall' ? '–' : (p.raum?.name ?? '–')}</td>
                        <td>
                          {!v ? (
                            <Chip ton="dringend">Vorschlag wählen</Chip>
                          ) : v.art === 'ausfall' ? (
                            <Chip>{v.benachrichtigt_am ? 'Klasse informiert' : 'Entfällt'}</Chip>
                          ) : (
                            <Chip ton="erfolg">Eingeplant</Chip>
                          )}
                        </td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
          )}
        </Karte>

        <aside>
          <Karte titel="Heute zu erledigen">
            {daten.aufgaben.length === 0 ? (
              <Leer>Alles erledigt.</Leer>
            ) : (
              daten.aufgaben.map((a) => (
                <div key={a.art} className={`aufgabe ${a.dringend ? 'aufgabe-dringend' : ''}`}>
                  <div>
                    <strong>{a.titel}</strong>
                    <span className="nebentext">{a.text}</span>
                  </div>
                  <button className={a.dringend ? 'dringend' : ''} onClick={() => oeffne(a.seite)}>
                    {a.knopf}
                  </button>
                </div>
              ))
            )}
          </Karte>

          <Karte titel="Abwesend heute">
            {daten.abwesend.length === 0 ? (
              <Leer>Heute niemand abwesend.</Leer>
            ) : (
              <ul className="personenliste">
                {daten.abwesend.map((a) => (
                  <li key={a.lehrkraft.id}>
                    <Avatar name={`${a.lehrkraft.vorname} ${a.lehrkraft.nachname}`} rolle="lehrkraft" />
                    <div>
                      <div className="person-name">
                        {a.lehrkraft.vorname} {a.lehrkraft.nachname}
                      </div>
                      {/* Bewusst ohne Grund (Entscheidung 19.12.2026): nur „abwesend“ und der Zeitraum. */}
                      <div className="nebentext">Abwesend · {vonBis(a.von, a.bis, daten.datum)}</div>
                    </div>
                  </li>
                ))}
              </ul>
            )}
          </Karte>

          <Karte titel="Automatisch versendet">
            {daten.versendet.length === 0 ? (
              <Leer>Heute noch keine Nachrichten an Eltern oder Betriebe.</Leer>
            ) : (
              <ul className="versandliste">
                {daten.versendet.map((n, i) => (
                  <li key={i}>
                    <b>{uhrzeit(n.zeit)}</b> · Verteiler {n.klasse}: {n.text}
                  </li>
                ))}
              </ul>
            )}
          </Karte>
        </aside>
      </div>
    </>
  )
}
