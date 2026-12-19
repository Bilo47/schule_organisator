// Eigene Oberfläche für Schülerinnen und Schüler (#106): keine abgespeckte Lehrkraft-Ansicht,
// sondern vier schlanke Bereiche, Handy zuerst, im Design der Mockup-Screens „Schüler-App“.
// Ruft ausschließlich /api/me/... auf.
import { useMemo, useState } from 'react'
import { Avatar, Chip, Fachpunkt, Karte, Kennzahl, Leer, Meldung, Segment, Stundenzelle } from '../design/Bausteine'
import { fachFarbe } from '../design/fachfarben'
import { Symbol, type Symbolname } from '../design/Symbole'
import { useDaten } from '../seiten/useDaten'
import './schueler.css'
import {
  datumKurz,
  datumLang,
  isoDatum,
  montagDerWoche,
  naechsterSchultag,
  NOTENARTEN,
  WOCHENTAGE,
  wochentag,
  type MeFehlzeiten,
  type MeHausaufgabe,
  type MeNote,
  type MeStunde,
  type MeStundenplan,
  type MeVertretung,
} from './schuelerApi'

type Bereich = 'heute' | 'woche' | 'fehlzeiten' | 'noten'
const BEREICHE: { id: Bereich; titel: string; symbol: Symbolname }[] = [
  { id: 'heute', titel: 'Heute', symbol: 'heute' },
  { id: 'woche', titel: 'Woche', symbol: 'stundenplan' },
  { id: 'fehlzeiten', titel: 'Fehlzeiten', symbol: 'fehlzeiten' },
  { id: 'noten', titel: 'Noten', symbol: 'noten' },
]

export default function SchuelerApp({ abmelden, jetzt }: { abmelden?: () => void; jetzt?: Date }) {
  const [bereich, setBereich] = useState<Bereich>('heute')
  // Einmal beim Öffnen festgehalten, damit sich "heute" nicht bei jedem Neuzeichnen verschiebt.
  const [heute] = useState(() => jetzt ?? new Date())
  const plan = useDaten<MeStundenplan | null>('/me/stundenplan', null)
  const tageProWoche = plan.daten?.schule.tage_pro_woche ?? 5
  const schultag = useMemo(() => naechsterSchultag(heute, tageProWoche), [heute, tageProWoche])
  const montag = montagDerWoche(schultag)
  const bis = new Date(montag)
  bis.setDate(bis.getDate() + 13)
  const vertretungen = useDaten<MeVertretung[]>(`/me/vertretungen?von=${isoDatum(montag)}&bis=${isoDatum(bis)}`, [])

  const ich = plan.daten?.schueler
  const planDa = plan.daten?.plan_vorhanden
  return (
    <div className="sa">
      <header className="sa-kopf">
        <div className="sa-kopf-text">
          <p className="sa-vorzeile">{datumLang(isoDatum(heute))}</p>
          <h1>{ich ? `Hallo ${ich.vorname}` : 'Mein Schultag'}</h1>
          {ich && plan.daten && (
            <p className="sa-vorzeile">
              Klasse {ich.klasse} · {plan.daten.schule.name}
            </p>
          )}
        </div>
        {ich && <Avatar name={`${ich.vorname} ${ich.nachname}`} rolle="schueler" />}
        {abmelden && (
          <button className="leise klein symbol" onClick={abmelden} aria-label="Abmelden" title="Abmelden">
            <Symbol name="abmelden" />
          </button>
        )}
      </header>

      <main className="sa-inhalt">
        {plan.fehler && <Meldung ton="fehler">{plan.fehler}</Meldung>}
        {plan.daten && !planDa && (bereich === 'heute' || bereich === 'woche') && (
          <Meldung ton="info">Deine Schule hat noch keinen Stundenplan veröffentlicht.</Meldung>
        )}
        {planDa && bereich === 'heute' && (
          <Heute plan={plan.daten!} tag={schultag} heute={heute} vertretungen={vertretungen.daten} />
        )}
        {planDa && bereich === 'woche' && <Woche plan={plan.daten!} montag={montag} vertretungen={vertretungen.daten} />}
        {bereich === 'fehlzeiten' && <Fehlzeiten />}
        {bereich === 'noten' && <Noten />}
      </main>

      <nav className="sa-leiste" aria-label="Bereiche">
        {BEREICHE.map((b) => (
          <button key={b.id} type="button" aria-current={bereich === b.id ? 'page' : undefined} onClick={() => setBereich(b.id)}>
            <Symbol name={b.symbol} groesse={22} />
            <span>{b.titel}</span>
          </button>
        ))}
      </nav>
    </div>
  )
}

function aenderungFuer(vertretungen: MeVertretung[], datum: string, planstundeId: number) {
  return vertretungen.find((v) => v.datum === datum && v.planstunde_id === planstundeId)
}

function vertretungText(v: MeVertretung) {
  return v.art === 'ausfall' ? 'Entfällt' : `Vertretung: ${v.vertretung?.nachname} (${v.vertretung?.kuerzel})`
}

/** Eine Zeile der Tagesliste: Nummer, Fachfarbe, Fach, Raum und Lehrkraft, Änderung als Chip. */
function Stundenzeile({ nr, fach, zeile, aenderung }: { nr: number; fach: MeStunde['fach']; zeile: string; aenderung?: MeVertretung }) {
  return (
    <li className={`sa-stunde ${aenderung ? `sa-stunde-${aenderung.art}` : ''}`}>
      <b className="sa-nr">{nr}</b>
      <span className="sa-balken" style={{ background: fachFarbe(fach).akzent }} aria-hidden="true" />
      <div className="sa-stunde-text">
        <div className="sa-stunde-fach">
          <span>{fach.name}</span>
          {aenderung && <Chip ton="dringend">{aenderung.art === 'ausfall' ? 'Entfällt' : 'Vertretung'}</Chip>}
        </div>
        <div className="sa-stunde-zeile">{aenderung?.art === 'vertretung' ? vertretungText(aenderung) : zeile}</div>
      </div>
    </li>
  )
}

function Heute({ plan, tag, heute, vertretungen }: { plan: MeStundenplan; tag: Date; heute: Date; vertretungen: MeVertretung[] }) {
  const datum = isoDatum(tag)
  const istHeute = datum === isoDatum(heute)
  const stunden = plan.stunden.filter((s) => s.tag === wochentag(tag)).sort((a, b) => a.stunde - b.stunde)
  const aenderungenHeute = vertretungen.filter((v) => v.datum === datum)
  const spaeter = vertretungen.filter((v) => v.datum > datum)
  const erste = stunden.find((s) => aenderungFuer(vertretungen, datum, s.planstunde_id)?.art !== 'ausfall')
  const ersteAenderung = erste ? aenderungFuer(vertretungen, datum, erste.planstunde_id) : undefined

  return (
    <>
      <h2 className="sa-titel">{istHeute ? 'Heute' : `Nächster Schultag: ${datumLang(datum)}`}</h2>
      {erste && (
        <div className="sa-als-naechstes">
          <div className="sa-als-naechstes-vorzeile">
            Erste Stunde · {stunden.length} {stunden.length === 1 ? 'Stunde' : 'Stunden'} {istHeute ? 'heute' : 'an diesem Tag'}
          </div>
          <div className="sa-als-naechstes-fach">{erste.fach.name}</div>
          <div className="sa-als-naechstes-zeile">
            {erste.stunde}. Stunde{erste.raum ? ` · Raum ${erste.raum}` : ''} ·{' '}
            {ersteAenderung?.vertretung ? `${ersteAenderung.vertretung.nachname} (Vertretung)` : erste.lehrkraft.nachname}
          </div>
        </div>
      )}
      {aenderungenHeute.length > 0 && (
        <div className="sa-aenderung">
          <Symbol name="vertretung" groesse={18} />
          <div>
            <b>{istHeute ? 'Änderungen heute:' : 'Änderungen an diesem Tag:'}</b>{' '}
            {aenderungenHeute
              .map((v) => `${v.fach.name} (${v.stunde}. Std.) ${v.art === 'ausfall' ? 'entfällt' : `mit ${v.vertretung?.nachname}`}`)
              .join(', ')}
            .
          </div>
        </div>
      )}
      {stunden.length === 0 ? (
        <Leer>An diesem Tag hast du keinen Unterricht.</Leer>
      ) : (
        <ul className="sa-liste" aria-label="Stunden">
          {stunden.map((s) => (
            <Stundenzeile
              key={s.planstunde_id}
              nr={s.stunde}
              fach={s.fach}
              zeile={`${s.raum ? `Raum ${s.raum} · ` : ''}${s.lehrkraft.nachname} (${s.lehrkraft.kuerzel})`}
              aenderung={aenderungFuer(vertretungen, datum, s.planstunde_id)}
            />
          ))}
        </ul>
      )}
      <Hausaufgaben />
      <Karte titel="Weitere Änderungen">
        {spaeter.length === 0 ? (
          <Leer>Keine weiteren Änderungen in den nächsten zwei Wochen.</Leer>
        ) : (
          <ul className="sa-liste" aria-label="Weitere Änderungen">
            {spaeter.map((v) => (
              <Stundenzeile key={`${v.datum}-${v.planstunde_id}`} nr={v.stunde} fach={v.fach} zeile={datumLang(v.datum)} aenderung={v} />
            ))}
          </ul>
        )}
      </Karte>
    </>
  )
}

/** Hausaufgaben der letzten zwei Wochen aus dem Klassenbuch. */
function Hausaufgaben() {
  const { daten } = useDaten<MeHausaufgabe[]>('/me/hausaufgaben', [])
  if (daten.length === 0) return null
  return (
    <Karte titel="Hausaufgaben">
      <ul className="sa-zeilen" aria-label="Hausaufgaben">
        {daten.map((h) => (
          <li key={`${h.datum}-${h.stunde}`}>
            <span>
              {h.fach && <Fachpunkt fach={h.fach} />}
              <b>{h.fach?.name ?? 'Ohne Fach'}</b>
              <small>
                {h.hausaufgaben} · aufgegeben am {datumKurz(h.datum)}
              </small>
            </span>
          </li>
        ))}
      </ul>
    </Karte>
  )
}

function Woche({ plan, montag, vertretungen }: { plan: MeStundenplan; montag: Date; vertretungen: MeVertretung[] }) {
  const [woche, setWoche] = useState<'diese' | 'naechste'>('diese')
  const tage = Array.from({ length: plan.schule.tage_pro_woche }, (_, i) => {
    const d = new Date(montag)
    d.setDate(d.getDate() + i + (woche === 'naechste' ? 7 : 0))
    return d
  })
  return (
    <>
      <h2 className="sa-titel">Stundenplan</h2>
      <Segment
        beschriftung="Woche wählen"
        wert={woche}
        aendern={setWoche}
        optionen={[
          { wert: 'diese', text: 'Diese Woche' },
          { wert: 'naechste', text: 'Nächste Woche' },
        ]}
      />
      <div className="sa-woche-rahmen">
        <table className="sa-woche">
          <thead>
            <tr>
              <th aria-label="Stunde" />
              {tage.map((d) => (
                <th key={isoDatum(d)}>
                  {WOCHENTAGE[wochentag(d) - 1].slice(0, 2)}
                  <small>
                    {d.getDate()}.{d.getMonth() + 1}.
                  </small>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {Array.from({ length: plan.schule.stunden_pro_tag }, (_, i) => i + 1).map((nr) => (
              <tr key={nr}>
                <th>{nr}</th>
                {tage.map((d) => {
                  const s = plan.stunden.find((x) => x.tag === wochentag(d) && x.stunde === nr)
                  const a = s ? aenderungFuer(vertretungen, isoDatum(d), s.planstunde_id) : undefined
                  return (
                    <td key={isoDatum(d)} className={a?.art === 'ausfall' ? 'sa-zelle-ausfall' : ''}>
                      {s && (
                        <Stundenzelle
                          fach={s.fach}
                          vertretung={a?.art === 'vertretung'}
                          titel={<span title={s.fach.name}>{s.fach.kuerzel}</span>}
                          zeile={a?.art === 'ausfall' ? 'entfällt' : `${a?.vertretung?.kuerzel ?? s.lehrkraft.kuerzel}${s.raum ? ` · ${s.raum}` : ''}`}
                        />
                      )}
                    </td>
                  )
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="nebentext">„V“ = Vertretung, durchgestrichen = entfällt.</p>
    </>
  )
}

function Fehlzeiten() {
  const { daten, fehler } = useDaten<MeFehlzeiten | null>('/me/fehlzeiten', null)
  if (fehler) return <Meldung ton="fehler">{fehler}</Meldung>
  if (!daten) return <Leer>Lädt …</Leer>
  return (
    <>
      <h2 className="sa-titel">Fehlzeiten</h2>
      <div className="sa-kennzahlen">
        <Kennzahl bezeichnung="Stunden gefehlt" wert={daten.stunden} />
        <Kennzahl bezeichnung="entschuldigt" wert={daten.entschuldigt} ton="erfolg" />
        <Kennzahl bezeichnung="noch nicht entschuldigt" wert={daten.unentschuldigt} ton={daten.unentschuldigt > 0 ? 'dringend' : 'erfolg'} />
      </div>
      <Karte titel="Letzte Fehlstunden">
        {daten.liste.length === 0 ? (
          <Leer>Keine Fehlzeiten eingetragen.</Leer>
        ) : (
          <ul className="sa-zeilen">
            {daten.liste.map((f) => (
              <li key={`${f.datum}-${f.stunde}`}>
                <span>
                  {datumKurz(f.datum)}
                  <small>
                    {f.stunde}. Stunde{f.fach ? ` · ${f.fach}` : ''}
                  </small>
                </span>
                <Chip ton={f.entschuldigt ? 'erfolg' : 'dringend'}>{f.entschuldigt ? 'entschuldigt' : 'offen'}</Chip>
              </li>
            ))}
          </ul>
        )}
      </Karte>
      <p className="nebentext">Entschuldigungen gibst du vorerst wie gewohnt bei deiner Klassenleitung ab.</p>
    </>
  )
}

function Noten() {
  const { daten, fehler } = useDaten<MeNote[] | null>('/me/noten', null)
  if (fehler) return <Meldung ton="fehler">{fehler}</Meldung>
  if (!daten) return <Leer>Lädt …</Leer>

  const proFach = new Map<string, MeNote[]>()
  for (const n of daten) proFach.set(n.fach.name, [...(proFach.get(n.fach.name) ?? []), n])
  const faecher = [...proFach.entries()].sort(([a], [b]) => a.localeCompare(b, 'de'))

  return (
    <>
      <h2 className="sa-titel">Noten</h2>
      <p className="nebentext">Du siehst nur Noten, die deine Lehrkraft schon freigegeben hat.</p>
      {faecher.length === 0 && <Leer>Noch keine Noten freigegeben.</Leer>}
      {faecher.map(([fach, noten]) => {
        const schnitt = noten.reduce((s, n) => s + n.note, 0) / noten.length
        return (
          <Karte
            key={fach}
            titel={
              <>
                <Fachpunkt fach={noten[0].fach} />
                {fach}
              </>
            }
            aktion={<span className="sa-schnitt">Schnitt {schnitt.toLocaleString('de-DE', { maximumFractionDigits: 1 })}</span>}
          >
            <ul className="sa-zeilen">
              {noten.map((n) => (
                <li key={`${n.datum}-${n.bezeichnung}`}>
                  <span>
                    {n.bezeichnung}
                    <small>
                      {NOTENARTEN[n.art]} · {datumKurz(n.datum)}
                    </small>
                  </span>
                  <strong className="sa-note">{n.note}</strong>
                </li>
              ))}
            </ul>
          </Karte>
        )
      })}
    </>
  )
}
