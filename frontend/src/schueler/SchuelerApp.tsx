// Eigene Oberfläche für Schülerinnen und Schüler (#106): keine abgespeckte Lehrkraft-Ansicht,
// sondern vier schlanke Bereiche, Handy zuerst. Ruft ausschließlich /api/me/... auf.
import { useMemo, useState } from 'react'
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
  type MeNote,
  type MeStunde,
  type MeStundenplan,
  type MeVertretung,
} from './schuelerApi'

type Bereich = 'heute' | 'woche' | 'fehlzeiten' | 'noten'
const BEREICHE: { id: Bereich; titel: string }[] = [
  { id: 'heute', titel: 'Heute' },
  { id: 'woche', titel: 'Woche' },
  { id: 'fehlzeiten', titel: 'Fehlzeiten' },
  { id: 'noten', titel: 'Noten' },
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
  return (
    <div className="schueler-app">
      <header className="sa-kopf">
        <div>
          <h1>Mein Schultag</h1>
          {ich && (
            <p className="sa-wer">
              {ich.vorname} {ich.nachname} · Klasse {ich.klasse}
            </p>
          )}
        </div>
        {abmelden && (
          <button className="sa-abmelden" onClick={abmelden}>
            Abmelden
          </button>
        )}
      </header>

      <nav className="sa-reiter" aria-label="Bereiche">
        {BEREICHE.map((b) => (
          <button key={b.id} aria-current={bereich === b.id ? 'page' : undefined} onClick={() => setBereich(b.id)}>
            {b.titel}
          </button>
        ))}
      </nav>

      <main className="sa-inhalt">
        {plan.fehler && <p className="sa-fehler">{plan.fehler}</p>}
        {plan.daten && !plan.daten.plan_vorhanden && (bereich === 'heute' || bereich === 'woche') && (
          <p className="sa-leer">Deine Schule hat noch keinen Stundenplan veröffentlicht.</p>
        )}
        {plan.daten?.plan_vorhanden && bereich === 'heute' && (
          <Heute plan={plan.daten} tag={schultag} heute={heute} vertretungen={vertretungen.daten} />
        )}
        {plan.daten?.plan_vorhanden && bereich === 'woche' && (
          <Woche plan={plan.daten} montag={montag} vertretungen={vertretungen.daten} />
        )}
        {bereich === 'fehlzeiten' && <Fehlzeiten />}
        {bereich === 'noten' && <Noten />}
      </main>
    </div>
  )
}

function aenderungFuer(vertretungen: MeVertretung[], datum: string, planstundeId: number) {
  return vertretungen.find((v) => v.datum === datum && v.planstunde_id === planstundeId)
}

function Stundenzeile({ stunde, aenderung }: { stunde: MeStunde; aenderung?: MeVertretung }) {
  const klasse = aenderung ? (aenderung.art === 'ausfall' ? 'sa-stunde sa-ausfall' : 'sa-stunde sa-vertretung') : 'sa-stunde'
  return (
    <li className={klasse}>
      <span className="sa-nr">{stunde.stunde}.</span>
      <span className="sa-fach">
        <strong>{stunde.fach.name}</strong>
        <small>
          {stunde.raum ? `Raum ${stunde.raum} · ` : ''}
          {stunde.lehrkraft.nachname} ({stunde.lehrkraft.kuerzel})
        </small>
      </span>
      {aenderung?.art === 'ausfall' && <span className="sa-marke">Entfällt</span>}
      {aenderung?.art === 'vertretung' && (
        <span className="sa-marke">
          Vertretung: {aenderung.vertretung?.nachname} ({aenderung.vertretung?.kuerzel})
        </span>
      )}
    </li>
  )
}

function Heute({ plan, tag, heute, vertretungen }: { plan: MeStundenplan; tag: Date; heute: Date; vertretungen: MeVertretung[] }) {
  const datum = isoDatum(tag)
  const stunden = plan.stunden.filter((s) => s.tag === wochentag(tag)).sort((a, b) => a.stunde - b.stunde)
  const istHeute = datum === isoDatum(heute)
  const spaeter = vertretungen.filter((v) => v.datum > datum)

  return (
    <section>
      <h2>
        {istHeute ? 'Heute' : 'Nächster Schultag'}, {datumLang(datum)}
      </h2>
      {stunden.length === 0 ? (
        <p className="sa-leer">An diesem Tag hast du keinen Unterricht.</p>
      ) : (
        <ul className="sa-liste">
          {stunden.map((s) => (
            <Stundenzeile key={s.planstunde_id} stunde={s} aenderung={aenderungFuer(vertretungen, datum, s.planstunde_id)} />
          ))}
        </ul>
      )}
      <h3>Weitere Änderungen</h3>
      {spaeter.length === 0 ? (
        <p className="sa-leer">Keine weiteren Änderungen in den nächsten zwei Wochen.</p>
      ) : (
        <ul className="sa-liste">
          {spaeter.map((v) => (
            <li key={`${v.datum}-${v.planstunde_id}`} className={v.art === 'ausfall' ? 'sa-stunde sa-ausfall' : 'sa-stunde sa-vertretung'}>
              <span className="sa-nr">{v.stunde}.</span>
              <span className="sa-fach">
                <strong>{v.fach.name}</strong>
                <small>{datumLang(v.datum)}</small>
              </span>
              <span className="sa-marke">
                {v.art === 'ausfall' ? 'Entfällt' : `Vertretung: ${v.vertretung?.nachname} (${v.vertretung?.kuerzel})`}
              </span>
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}

function Woche({ plan, montag, vertretungen }: { plan: MeStundenplan; montag: Date; vertretungen: MeVertretung[] }) {
  const [versatz, setVersatz] = useState(0)
  const tage = Array.from({ length: plan.schule.tage_pro_woche }, (_, i) => {
    const d = new Date(montag)
    d.setDate(d.getDate() + i + versatz * 7)
    return d
  })
  return (
    <section>
      <div className="sa-wochenwahl" role="group" aria-label="Woche wählen">
        <button aria-pressed={versatz === 0} onClick={() => setVersatz(0)}>
          Diese Woche
        </button>
        <button aria-pressed={versatz === 1} onClick={() => setVersatz(1)}>
          Nächste Woche
        </button>
      </div>
      <div className="sa-woche-rahmen">
        <table className="sa-woche">
          <thead>
            <tr>
              <th>Std.</th>
              {tage.map((d) => (
                <th key={isoDatum(d)}>
                  {WOCHENTAGE[wochentag(d) - 1].slice(0, 2)} <small>{d.getDate()}.{d.getMonth() + 1}.</small>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {Array.from({ length: plan.schule.stunden_pro_tag }, (_, i) => i + 1).map((nr) => (
              <tr key={nr}>
                <th>{nr}.</th>
                {tage.map((d) => {
                  const s = plan.stunden.find((x) => x.tag === wochentag(d) && x.stunde === nr)
                  const a = s ? aenderungFuer(vertretungen, isoDatum(d), s.planstunde_id) : undefined
                  return (
                    <td key={isoDatum(d)} className={a ? (a.art === 'ausfall' ? 'sa-ausfall' : 'sa-vertretung') : ''}>
                      {s && (
                        <>
                          <strong title={s.fach.name}>{s.fach.kuerzel}</strong>
                          <small>{a?.art === 'ausfall' ? 'entfällt' : a ? a.vertretung?.kuerzel : s.lehrkraft.kuerzel}</small>
                          {s.raum && <small>{s.raum}</small>}
                        </>
                      )}
                    </td>
                  )
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="sa-legende">
        <span className="sa-punkt sa-vertretung" /> Vertretung <span className="sa-punkt sa-ausfall" /> Entfällt
      </p>
    </section>
  )
}

function Fehlzeiten() {
  const { daten, fehler } = useDaten<MeFehlzeiten | null>('/me/fehlzeiten', null)
  if (fehler) return <p className="sa-fehler">{fehler}</p>
  if (!daten) return <p className="sa-leer">Lädt …</p>
  return (
    <section>
      <h2>Meine Fehlzeiten</h2>
      <div className="sa-zahlen">
        <div>
          <strong>{daten.stunden}</strong>
          <span>Stunden gefehlt</span>
        </div>
        <div>
          <strong>{daten.entschuldigt}</strong>
          <span>entschuldigt</span>
        </div>
        <div className={daten.unentschuldigt > 0 ? 'sa-offen' : ''}>
          <strong>{daten.unentschuldigt}</strong>
          <span>noch nicht entschuldigt</span>
        </div>
      </div>
      {daten.liste.length === 0 ? (
        <p className="sa-leer">Keine Fehlzeiten eingetragen.</p>
      ) : (
        <ul className="sa-liste">
          {daten.liste.map((f) => (
            <li key={`${f.datum}-${f.stunde}`} className="sa-stunde">
              <span className="sa-nr">{f.stunde}.</span>
              <span className="sa-fach">
                <strong>{datumKurz(f.datum)}</strong>
                <small>{f.fach ?? 'Fach nicht eingetragen'}</small>
              </span>
              <span className={f.entschuldigt ? 'sa-marke sa-ok' : 'sa-marke'}>{f.entschuldigt ? 'entschuldigt' : 'offen'}</span>
            </li>
          ))}
        </ul>
      )}
      <p className="sa-hinweis">Entschuldigungen gibst du vorerst wie gewohnt bei deiner Klassenleitung ab.</p>
    </section>
  )
}

function Noten() {
  const { daten, fehler } = useDaten<MeNote[] | null>('/me/noten', null)
  if (fehler) return <p className="sa-fehler">{fehler}</p>
  if (!daten) return <p className="sa-leer">Lädt …</p>

  const proFach = new Map<string, MeNote[]>()
  for (const n of daten) proFach.set(n.fach.name, [...(proFach.get(n.fach.name) ?? []), n])
  const faecher = [...proFach.entries()].sort(([a], [b]) => a.localeCompare(b, 'de'))

  return (
    <section>
      <h2>Meine Noten</h2>
      <p className="sa-hinweis">Du siehst nur Noten, die deine Lehrkraft schon freigegeben hat.</p>
      {faecher.length === 0 && <p className="sa-leer">Noch keine Noten freigegeben.</p>}
      {faecher.map(([fach, noten]) => {
        const schnitt = noten.reduce((s, n) => s + n.note, 0) / noten.length
        return (
          <article key={fach} className="sa-fachkarte">
            <h3>
              {fach} <span className="sa-schnitt">Schnitt {schnitt.toLocaleString('de-DE', { maximumFractionDigits: 1 })}</span>
            </h3>
            <ul>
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
          </article>
        )
      })}
    </section>
  )
}
