import { useEffect, useMemo, useState } from 'react'
import { api, type Schule, type Stundenplan } from '../api'
import { Karte, Leer, Meldung, Segment, Seitenkopf, Stundenzelle } from '../design/Bausteine'
import { Symbol } from '../design/Symbole'
import Raster from './Raster'
import type { Rechte } from '../rechte'
import { useDaten } from './useDaten'

type Ansicht = 'klasse' | 'lehrkraft' | 'raum'

export default function StundenplanSeite({ schule, rechte }: { schule: Schule; rechte: Rechte }) {
  const darfErstellen = rechte.darf('stundenplan.erstellen')
  const basis = `/schulen/${schule.id}/stundenplaene`
  const liste = useDaten<Stundenplan[]>(basis, [])
  const [gewaehlt, setGewaehlt] = useState<number | null>(null)
  const [fehler, setFehler] = useState<string | null>(null)
  const [ansicht, setAnsicht] = useState<Ansicht>('klasse')
  const [filter, setFilter] = useState('')

  const planId = gewaehlt ?? liste.daten.find((p) => p.aktiv)?.id ?? liste.daten[0]?.id ?? null
  const plan = useDaten<Stundenplan | null>(planId ? `${basis}/${planId}` : null, null)
  const { neuLaden: listeNeu } = liste
  const { neuLaden: planNeu } = plan

  // Solange ein Plan rechnet, alle 2 Sekunden den Stand abfragen.
  const laeuft = liste.daten.some((p) => p.status === 'wartet' || p.status === 'rechnet')
  useEffect(() => {
    if (!laeuft) return
    const t = setInterval(() => {
      listeNeu()
      planNeu()
    }, 2000)
    return () => clearInterval(t)
  }, [laeuft, listeNeu, planNeu])

  async function erstellen() {
    try {
      setFehler(null)
      const neu = await api.post<Stundenplan>(basis)
      setGewaehlt(neu.id)
      liste.neuLaden()
    } catch (e) {
      setFehler((e as Error).message)
    }
  }

  async function aktivieren(id: number) {
    try {
      setFehler(null)
      await api.post(`${basis}/${id}/aktivieren`)
      liste.neuLaden()
      plan.neuLaden()
    } catch (e) {
      setFehler((e as Error).message)
    }
  }

  const stunden = useMemo(() => plan.daten?.planstunden ?? [], [plan.daten])
  const auswahl = useMemo(() => {
    const namen = stunden.map((p) =>
      ansicht === 'klasse' ? p.unterricht.klasse.name : ansicht === 'lehrkraft' ? p.unterricht.lehrkraft.kuerzel : (p.raum?.name ?? '–'),
    )
    return [...new Set(namen)].sort()
  }, [stunden, ansicht])
  const aktuellerFilter = auswahl.includes(filter) ? filter : (auswahl[0] ?? '')
  const gefiltert = stunden.filter((p) =>
    ansicht === 'klasse'
      ? p.unterricht.klasse.name === aktuellerFilter
      : ansicht === 'lehrkraft'
        ? p.unterricht.lehrkraft.kuerzel === aktuellerFilter
        : p.raum?.name === aktuellerFilter,
  )

  const ansichtName = { klasse: 'Klasse', lehrkraft: 'Lehrkraft', raum: 'Raum' }[ansicht]
  const aktiverPlan = liste.daten.find((p) => p.aktiv)

  return (
    <section>
      <Seitenkopf
        vorzeile={aktiverPlan ? `Aktiver Plan vom ${new Date(aktiverPlan.created_at).toLocaleDateString('de-DE')}` : 'Noch kein aktiver Plan'}
        titel="Stundenplan"
      >
        {stunden.length > 0 && (
          <>
            <Segment
              beschriftung="Ansicht"
              wert={ansicht}
              aendern={setAnsicht}
              optionen={[
                { wert: 'klasse', text: 'Klassen' },
                { wert: 'lehrkraft', text: 'Lehrkräfte' },
                { wert: 'raum', text: 'Räume' },
              ]}
            />
            <select aria-label="Auswahl" value={aktuellerFilter} onChange={(e) => setFilter(e.target.value)}>
              {auswahl.map((a) => (
                <option key={a}>{a}</option>
              ))}
            </select>
          </>
        )}
      </Seitenkopf>
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}

      <div className="spalten">
        <Karte
          titel={stunden.length > 0 ? `${ansichtName} ${aktuellerFilter}` : 'Wochenplan'}
          aktion={
            stunden.length > 0 && (
              <span className="legende">
                <span>
                  <i style={{ border: '1px dashed #dde1e8' }} />
                  Frei
                </span>
              </span>
            )
          }
        >
          {stunden.length > 0 ? (
            <Raster
              schule={schule}
              stunden={gefiltert}
              inhalt={(p) => (
                <Stundenzelle
                  fach={p.unterricht.fach}
                  titel={p.unterricht.fach.name}
                  zeile={[
                    ansicht !== 'klasse' && p.unterricht.klasse.name,
                    ansicht !== 'lehrkraft' && p.unterricht.lehrkraft.kuerzel,
                    ansicht !== 'raum' && p.raum?.name,
                  ]
                    .filter(Boolean)
                    .join(' · ')}
                />
              )}
            />
          ) : (
            <Leer>
              {plan.daten?.status === 'wartet' || plan.daten?.status === 'rechnet'
                ? 'Der Plan wird gerade berechnet.'
                : 'Noch kein Plan vorhanden.'}
            </Leer>
          )}
        </Karte>

        <aside>
          <Karte dunkel className="erstellung">
            <p className="erstellung-vorzeile">
              <Symbol name="funken" groesse={18} /> Automatische Erstellung
            </p>
            <p className="erstellung-titel">{erstellungsTitel(plan.daten, laeuft)}</p>
            {plan.daten && plan.daten.status !== 'fehler' && plan.daten.status !== 'wartet' && plan.daten.status !== 'rechnet' && (
              <div className="erstellung-zahlen">
                <div>
                  <b>{stunden.length}</b>
                  <span>Stunden verteilt</span>
                </div>
                <div>
                  <b className={plan.daten.harte_verstoesse ? 'koralle' : 'gruen'}>{plan.daten.harte_verstoesse ?? 0}</b>
                  <span>harte Konflikte</span>
                </div>
                <div>
                  <b>{plan.daten.rechenzeit_sekunden ?? '–'} s</b>
                  <span>Rechenzeit</span>
                </div>
                <div>
                  <b className={plan.daten.weiche_strafpunkte ? 'koralle' : ''}>{plan.daten.weiche_strafpunkte ?? 0}</b>
                  <span>Strafpunkte Wünsche</span>
                </div>
              </div>
            )}
            {darfErstellen && (
              <button className="erstellung-knopf" onClick={erstellen} disabled={laeuft}>
                <Symbol name="funken" groesse={18} />
                {laeuft ? 'Plan wird berechnet …' : 'Plan automatisch erstellen'}
              </button>
            )}
          </Karte>

          {plan.daten && <PlanInfo plan={plan.daten} aktivieren={darfErstellen ? aktivieren : undefined} />}

          {liste.daten.length > 0 && (
            <Karte titel="Erstellte Pläne">
              <label className="feld">
                Plan anzeigen
                <select aria-label="Plan" value={planId ?? ''} onChange={(e) => setGewaehlt(Number(e.target.value))}>
                  {liste.daten.map((p) => (
                    <option key={p.id} value={p.id}>
                      Plan {p.id} vom {new Date(p.created_at).toLocaleString('de-DE')} ({STATUS[p.status]}
                      {p.aktiv ? ', aktiv' : ''})
                    </option>
                  ))}
                </select>
              </label>
            </Karte>
          )}
        </aside>
      </div>
    </section>
  )
}

const STATUS: Record<Stundenplan['status'], string> = {
  wartet: 'wartet',
  rechnet: 'rechnet',
  fertig: 'fertig',
  unvollstaendig: 'unvollständig',
  fehler: 'Fehler',
}

function erstellungsTitel(plan: Stundenplan | null, laeuft: boolean): string {
  if (laeuft) return 'Der Generator rechnet. Das dauert bis zu ein paar Minuten.'
  if (!plan) return 'Alle Klassen auf einmal verplanen, ohne Konflikte.'
  if (plan.status === 'fehler') return 'Die letzte Berechnung ist fehlgeschlagen.'
  if (plan.status === 'unvollstaendig') return `${plan.nicht_verplant} Wochenstunden ohne Platz.`
  return plan.machbar ? `Konfliktfrei verplant in ${plan.rechenzeit_sekunden} Sek.` : `${plan.harte_verstoesse} Konflikte im Plan.`
}

function PlanInfo({ plan, aktivieren }: { plan: Stundenplan; aktivieren?: (id: number) => void }) {
  if (plan.status === 'fehler') return <Meldung ton="fehler" titel="Berechnung fehlgeschlagen">{plan.fehlermeldung}</Meldung>
  if (plan.status === 'wartet' || plan.status === 'rechnet') return null
  const verstoesse = (plan.regelverstoesse ?? []).filter((v) => v.hart)
  const aktivSetzen = !plan.aktiv && aktivieren && plan.status === 'fertig' && (
    <p style={{ margin: '12px 0 0' }}>
      <button className="klein" onClick={() => aktivieren(plan.id)}>
        Als aktiven Plan setzen
      </button>
    </p>
  )
  if (plan.status === 'unvollstaendig' || !plan.machbar) {
    return (
      <Meldung ton="warnung" titel={plan.status === 'unvollstaendig' ? 'Plan unvollständig' : `${plan.harte_verstoesse} Konflikte`}>
        {plan.status === 'unvollstaendig'
          ? `Achtung: ${plan.nicht_verplant} Wochenstunden haben keinen Platz bekommen. Der Plan wird nicht automatisch aktiv.`
          : `Achtung: ${plan.harte_verstoesse} Konflikte. Bitte Stundentafel, Räume oder Sperrzeiten prüfen.`}
        {verstoesse.length > 0 && (
          <ul>
            {verstoesse.map((v) => (
              <li key={v.regel}>
                {v.regel}: {v.anzahl}×
              </li>
            ))}
          </ul>
        )}
        {aktivSetzen}
      </Meldung>
    )
  }
  return (
    <Meldung ton="erfolg" titel={plan.aktiv ? 'Dieser Plan ist aktiv.' : 'Plan ist fertig.'}>
      Plan ohne Konflikte erstellt in {plan.rechenzeit_sekunden} Sekunden, {plan.weiche_strafpunkte} Strafpunkte für Wunschregeln.
      {aktivSetzen}
    </Meldung>
  )
}
