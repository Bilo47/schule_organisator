import { useEffect, useMemo, useState } from 'react'
import { api, type Schule, type Stundenplan } from '../api'
import Raster from './Raster'
import { useDaten } from './useDaten'

type Ansicht = 'klasse' | 'lehrkraft' | 'raum'

export default function StundenplanSeite({ schule }: { schule: Schule }) {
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
    await api.post(`${basis}/${id}/aktivieren`)
    liste.neuLaden()
    plan.neuLaden()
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

  return (
    <section>
      <h2>Stundenplan</h2>
      <div className="werkzeuge">
        <button className="primaer" onClick={erstellen} disabled={laeuft}>
          {laeuft ? 'Plan wird berechnet …' : 'Plan automatisch erstellen'}
        </button>
        {liste.daten.length > 0 && (
          <select aria-label="Plan" value={planId ?? ''} onChange={(e) => setGewaehlt(Number(e.target.value))}>
            {liste.daten.map((p) => (
              <option key={p.id} value={p.id}>
                Plan {p.id} vom {new Date(p.created_at).toLocaleString('de-DE')} ({p.status}
                {p.aktiv ? ', aktiv' : ''})
              </option>
            ))}
          </select>
        )}
      </div>
      {fehler && <p className="fehler">{fehler}</p>}
      {plan.daten && <PlanInfo plan={plan.daten} aktivieren={aktivieren} />}

      {stunden.length > 0 && (
        <>
          <div className="werkzeuge">
            <select aria-label="Ansicht" value={ansicht} onChange={(e) => setAnsicht(e.target.value as Ansicht)}>
              <option value="klasse">nach Klasse</option>
              <option value="lehrkraft">nach Lehrkraft</option>
              <option value="raum">nach Raum</option>
            </select>
            <select aria-label="Auswahl" value={aktuellerFilter} onChange={(e) => setFilter(e.target.value)}>
              {auswahl.map((a) => (
                <option key={a}>{a}</option>
              ))}
            </select>
          </div>
          <Raster
            schule={schule}
            stunden={gefiltert}
            inhalt={(p) => (
              <>
                <strong>{p.unterricht.fach.kuerzel}</strong>
                {ansicht !== 'klasse' && `${p.unterricht.klasse.name} `}
                {ansicht !== 'lehrkraft' && `${p.unterricht.lehrkraft.kuerzel} `}
                {ansicht !== 'raum' && p.raum?.name}
              </>
            )}
          />
        </>
      )}
    </section>
  )
}

function PlanInfo({ plan, aktivieren }: { plan: Stundenplan; aktivieren: (id: number) => void }) {
  if (plan.status === 'fehler') return <p className="fehler">{plan.fehlermeldung}</p>
  if (plan.status !== 'fertig') return <p className="hinweis">Der Generator rechnet. Das dauert bis zu ein paar Minuten.</p>
  return (
    <p className={plan.machbar ? 'hinweis' : 'warnung'}>
      {plan.machbar
        ? `Plan ohne Konflikte erstellt in ${plan.rechenzeit_sekunden} Sekunden, ${plan.weiche_strafpunkte} Strafpunkte für Wunschregeln.`
        : `Achtung: ${plan.harte_verstoesse} Konflikte (z. B. Lehrkraft doppelt belegt). Bitte Stundentafel, Räume oder Sperrzeiten prüfen.`}{' '}
      {plan.aktiv ? <strong>Dieser Plan ist aktiv.</strong> : <button onClick={() => aktivieren(plan.id)}>Als aktiven Plan setzen</button>}
    </p>
  )
}
