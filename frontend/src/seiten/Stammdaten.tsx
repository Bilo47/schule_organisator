import { useState, type FormEvent } from 'react'
import { api, TAGE, type Fach, type Klasse, type Lehrkraft, type Raum, type Schule, type Unterricht } from '../api'
import { useDaten } from './useDaten'

const TABS = ['Lehrkräfte', 'Fächer', 'Klassen', 'Räume', 'Stundentafel'] as const
type Tab = (typeof TABS)[number]

export default function Stammdaten({ schule }: { schule: Schule }) {
  const [tab, setTab] = useState<Tab>('Lehrkräfte')
  const basis = `/schulen/${schule.id}`
  const faecher = useDaten<Fach[]>(`${basis}/faecher`, [])
  const lehrkraefte = useDaten<Lehrkraft[]>(`${basis}/lehrkraefte`, [])
  const klassen = useDaten<Klasse[]>(`${basis}/klassen`, [])
  const raeume = useDaten<Raum[]>(`${basis}/raeume`, [])
  const unterrichte = useDaten<Unterricht[]>(`${basis}/unterrichte`, [])
  const [fehler, setFehler] = useState<string | null>(null)

  async function ausfuehren(aktion: () => Promise<unknown>, danach: () => void) {
    try {
      setFehler(null)
      await aktion()
      danach()
    } catch (e) {
      setFehler((e as Error).message)
    }
  }
  const loeschen = (pfad: string, danach: () => void) => ausfuehren(() => api.delete(pfad), danach)

  return (
    <section>
      <h2>Stammdaten</h2>
      <div className="tabs">
        {TABS.map((t) => (
          <button key={t} className={t === tab ? 'aktiv' : ''} onClick={() => setTab(t)}>
            {t}
          </button>
        ))}
      </div>
      {fehler && <p className="fehler">{fehler}</p>}

      {tab === 'Lehrkräfte' && (
        <>
          <LehrkraftFormular
            faecher={faecher.daten}
            schule={schule}
            speichern={(d) => ausfuehren(() => api.post(`${basis}/lehrkraefte`, d), lehrkraefte.neuLaden)}
          />
          <table>
            <thead>
              <tr>
                <th>Kürzel</th>
                <th>Name</th>
                <th>Soll/Woche</th>
                <th>Fächer</th>
                <th>Sperrzeiten</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {lehrkraefte.daten.map((l) => (
                <tr key={l.id}>
                  <td>{l.kuerzel}</td>
                  <td>
                    {l.vorname} {l.nachname}
                  </td>
                  <td>{l.soll_stunden}</td>
                  <td>{l.faecher.map((f) => f.kuerzel).join(', ')}</td>
                  <td>{l.sperrzeiten.map((s) => `${TAGE[s.tag - 1]} ${s.stunde}.`).join(', ')}</td>
                  <td>
                    <button onClick={() => loeschen(`${basis}/lehrkraefte/${l.id}`, lehrkraefte.neuLaden)}>Löschen</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </>
      )}

      {tab === 'Fächer' && (
        <EinfacheListe
          felder={[
            ['kuerzel', 'Kürzel'],
            ['name', 'Name'],
          ]}
          eintraege={faecher.daten.map((f) => ({ id: f.id, werte: [f.kuerzel, f.name] }))}
          anlegen={(d) => ausfuehren(() => api.post(`${basis}/faecher`, d), faecher.neuLaden)}
          loeschen={(id) => loeschen(`${basis}/faecher/${id}`, faecher.neuLaden)}
        />
      )}

      {tab === 'Klassen' && (
        <EinfacheListe
          felder={[
            ['name', 'Name'],
            ['benachrichtigung_email', 'E-Mail-Verteiler (Eltern/Betriebe)'],
          ]}
          eintraege={klassen.daten.map((k) => ({ id: k.id, werte: [k.name, k.benachrichtigung_email ?? ''] }))}
          anlegen={(d) => ausfuehren(() => api.post(`${basis}/klassen`, d), klassen.neuLaden)}
          loeschen={(id) => loeschen(`${basis}/klassen/${id}`, klassen.neuLaden)}
        />
      )}

      {tab === 'Räume' && (
        <EinfacheListe
          felder={[['name', 'Name']]}
          eintraege={raeume.daten.map((r) => ({ id: r.id, werte: [r.name] }))}
          anlegen={(d) => ausfuehren(() => api.post(`${basis}/raeume`, d), raeume.neuLaden)}
          loeschen={(id) => loeschen(`${basis}/raeume/${id}`, raeume.neuLaden)}
        />
      )}

      {tab === 'Stundentafel' && (
        <>
          <UnterrichtFormular
            klassen={klassen.daten}
            faecher={faecher.daten}
            lehrkraefte={lehrkraefte.daten}
            speichern={(d) => ausfuehren(() => api.post(`${basis}/unterrichte`, d), unterrichte.neuLaden)}
          />
          <table>
            <thead>
              <tr>
                <th>Klasse</th>
                <th>Fach</th>
                <th>Lehrkraft</th>
                <th>Wochenstunden</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {[...unterrichte.daten]
                .sort((a, b) => a.klasse.name.localeCompare(b.klasse.name) || a.fach.kuerzel.localeCompare(b.fach.kuerzel))
                .map((u) => (
                  <tr key={u.id}>
                    <td>{u.klasse.name}</td>
                    <td>{u.fach.name}</td>
                    <td>{u.lehrkraft.kuerzel}</td>
                    <td>{u.wochenstunden}</td>
                    <td>
                      <button onClick={() => loeschen(`${basis}/unterrichte/${u.id}`, unterrichte.neuLaden)}>Löschen</button>
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </>
      )}
    </section>
  )
}

function EinfacheListe(props: {
  felder: [string, string][]
  eintraege: { id: number; werte: string[] }[]
  anlegen: (daten: Record<string, string>) => void
  loeschen: (id: number) => void
}) {
  function absenden(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const daten = Object.fromEntries(new FormData(formular)) as Record<string, string>
    props.anlegen(daten)
    formular.reset()
  }
  return (
    <>
      <form className="zeile" onSubmit={absenden}>
        {props.felder.map(([name, beschriftung], i) => (
          <input key={name} name={name} placeholder={beschriftung} aria-label={beschriftung} required={i === 0} />
        ))}
        <button className="primaer">Hinzufügen</button>
      </form>
      <table>
        <thead>
          <tr>
            {props.felder.map(([name, beschriftung]) => (
              <th key={name}>{beschriftung}</th>
            ))}
            <th />
          </tr>
        </thead>
        <tbody>
          {props.eintraege.map((e) => (
            <tr key={e.id}>
              {e.werte.map((w, i) => (
                <td key={i}>{w}</td>
              ))}
              <td>
                <button onClick={() => props.loeschen(e.id)}>Löschen</button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </>
  )
}

function LehrkraftFormular(props: { faecher: Fach[]; schule: Schule; speichern: (d: unknown) => void }) {
  function absenden(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const fd = new FormData(formular)
    // Sperrzeiten als Text, z. B. "Mo 1, Mo 2, Fr 8"
    const sperrzeiten = String(fd.get('sperrzeiten') ?? '')
      .split(',')
      .map((s) => s.trim().match(/^(\w\w)\s*(\d+)/))
      .filter((m): m is RegExpMatchArray => m !== null && TAGE.includes(m[1]))
      .map((m) => ({ tag: TAGE.indexOf(m[1]) + 1, stunde: Number(m[2]) }))
    props.speichern({
      kuerzel: fd.get('kuerzel'),
      vorname: fd.get('vorname'),
      nachname: fd.get('nachname'),
      email: fd.get('email') || null,
      soll_stunden: Number(fd.get('soll_stunden') || 0),
      fach_ids: fd.getAll('fach_ids').map(Number),
      sperrzeiten,
    })
    formular.reset()
  }
  return (
    <form className="zeile" onSubmit={absenden}>
      <input name="kuerzel" placeholder="Kürzel" aria-label="Kürzel" required size={6} />
      <input name="vorname" placeholder="Vorname" aria-label="Vorname" required />
      <input name="nachname" placeholder="Nachname" aria-label="Nachname" required />
      <input name="email" type="email" placeholder="E-Mail" aria-label="E-Mail" />
      <input name="soll_stunden" type="number" step="0.5" placeholder="Soll/Woche" aria-label="Sollstunden" size={6} />
      <select name="fach_ids" multiple aria-label="Fächer" size={3}>
        {props.faecher.map((f) => (
          <option key={f.id} value={f.id}>
            {f.kuerzel}
          </option>
        ))}
      </select>
      <input name="sperrzeiten" placeholder="Sperrzeiten, z. B. Mo 1, Fr 8" aria-label="Sperrzeiten" />
      <button className="primaer">Hinzufügen</button>
    </form>
  )
}

function UnterrichtFormular(props: {
  klassen: Klasse[]
  faecher: Fach[]
  lehrkraefte: Lehrkraft[]
  speichern: (d: unknown) => void
}) {
  function absenden(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    props.speichern({
      klasse_id: Number(fd.get('klasse_id')),
      fach_id: Number(fd.get('fach_id')),
      lehrkraft_id: Number(fd.get('lehrkraft_id')),
      wochenstunden: Number(fd.get('wochenstunden')),
    })
  }
  return (
    <form className="zeile" onSubmit={absenden}>
      <select name="klasse_id" aria-label="Klasse" required>
        {props.klassen.map((k) => (
          <option key={k.id} value={k.id}>
            {k.name}
          </option>
        ))}
      </select>
      <select name="fach_id" aria-label="Fach" required>
        {props.faecher.map((f) => (
          <option key={f.id} value={f.id}>
            {f.name}
          </option>
        ))}
      </select>
      <select name="lehrkraft_id" aria-label="Lehrkraft" required>
        {props.lehrkraefte.map((l) => (
          <option key={l.id} value={l.id}>
            {l.kuerzel}
          </option>
        ))}
      </select>
      <input name="wochenstunden" type="number" min={1} max={40} defaultValue={2} aria-label="Wochenstunden" />
      <button className="primaer">Hinzufügen</button>
    </form>
  )
}
