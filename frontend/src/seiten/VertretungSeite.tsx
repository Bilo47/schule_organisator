import { useState, type FormEvent } from 'react'
import { api, heute, TAGE, type Abwesenheit, type Bedarf, type Lehrkraft, type Schule } from '../api'
import { useDaten } from './useDaten'

const GRUENDE = ['krank', 'fortbildung', 'klassenfahrt', 'sonstiges']

export default function VertretungSeite({ schule }: { schule: Schule }) {
  const basis = `/schulen/${schule.id}`
  const [datum, setDatum] = useState(heute())
  const [fehler, setFehler] = useState<string | null>(null)
  const lehrkraefte = useDaten<Lehrkraft[]>(`${basis}/lehrkraefte`, [])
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
        lehrkraft_id: Number(fd.get('lehrkraft_id')),
        von: fd.get('von'),
        bis: fd.get('bis'),
        grund: fd.get('grund'),
      }),
    )
  }

  const regeln = (planstundeId: number, art: 'vertretung' | 'ausfall', lehrkraftId?: number) =>
    ausfuehren(() =>
      api.post(`${basis}/vertretungen`, { planstunde_id: planstundeId, datum, art, vertretung_lehrkraft_id: lehrkraftId ?? null }),
    )

  const wochentag = new Date(`${datum}T12:00:00`).getDay() // 0 = Sonntag

  return (
    <section>
      <h2>Vertretungsplan</h2>
      <div className="werkzeuge">
        <label>
          Datum <input type="date" value={datum} onChange={(e) => setDatum(e.target.value)} />
        </label>
        <span className="hinweis">{wochentag >= 1 && wochentag <= 6 ? TAGE[wochentag - 1] : 'Sonntag'}</span>
      </div>

      <h3>Abwesenheit melden</h3>
      <form className="zeile" onSubmit={abwesenheitMelden}>
        <select name="lehrkraft_id" aria-label="Lehrkraft" required>
          {lehrkraefte.daten.map((l) => (
            <option key={l.id} value={l.id}>
              {l.kuerzel} – {l.vorname} {l.nachname}
            </option>
          ))}
        </select>
        <input name="von" type="date" defaultValue={datum} aria-label="von" required />
        <input name="bis" type="date" defaultValue={datum} aria-label="bis" required />
        <select name="grund" aria-label="Grund">
          {GRUENDE.map((g) => (
            <option key={g}>{g}</option>
          ))}
        </select>
        <button className="primaer">Melden</button>
      </form>
      {fehler && <p className="fehler">{fehler}</p>}

      {abwesenheiten.daten.length > 0 && (
        <p>
          Abwesend:{' '}
          {abwesenheiten.daten.map((a) => (
            <span key={a.id}>
              {a.lehrkraft.kuerzel} ({a.grund}, bis {new Date(a.bis).toLocaleDateString('de-DE')}){' '}
              <button onClick={() => ausfuehren(() => api.delete(`${basis}/abwesenheiten/${a.id}`))} aria-label={`Abwesenheit ${a.lehrkraft.kuerzel} löschen`}>
                ×
              </button>{' '}
            </span>
          ))}
        </p>
      )}

      <h3>Betroffene Stunden</h3>
      {bedarf.daten.length === 0 && <p className="hinweis">Keine Stunden zu vertreten.</p>}
      {bedarf.daten.map(({ planstunde: p, vertretung: v, vorschlaege }) => (
        <div key={p.id} className="karte">
          <strong>
            {p.stunde}. Stunde · {p.unterricht.klasse.name} · {p.unterricht.fach.name}
          </strong>{' '}
          (fehlt: {p.unterricht.lehrkraft.kuerzel}, Raum {p.raum?.name})
          {v ? (
            <p>
              {v.art === 'ausfall' ? 'Fällt aus.' : `Vertretung durch ${v.vertretung_lehrkraft?.kuerzel}.`}{' '}
              {v.benachrichtigt_am && <span className="hinweis">Klasse wurde benachrichtigt.</span>}{' '}
              <button onClick={() => ausfuehren(() => api.delete(`${basis}/vertretungen/${v.id}`))}>Zurücknehmen</button>
            </p>
          ) : (
            <div className="vorschlaege">
              {vorschlaege.map((s) => (
                <button key={s.lehrkraft_id} onClick={() => regeln(p.id, 'vertretung', s.lehrkraft_id)} title={s.name}>
                  {s.kuerzel}
                  {s.hat_fach ? ' ✓ Fach' : ''} · {s.zusatzstunden_im_monat} Zusatzstd.
                </button>
              ))}
              {vorschlaege.length === 0 && <span className="warnung">Niemand frei.</span>}
              <button onClick={() => regeln(p.id, 'ausfall')}>Ausfallen lassen</button>
            </div>
          )}
        </div>
      ))}
    </section>
  )
}
