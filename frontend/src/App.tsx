import { useEffect, useState } from 'react'
import { api, type Schule } from './api'
import Abrechnung from './seiten/Abrechnung'
import Klassenbuch from './seiten/Klassenbuch'
import Stammdaten from './seiten/Stammdaten'
import StundenplanSeite from './seiten/StundenplanSeite'
import VertretungSeite from './seiten/VertretungSeite'

type BackendStatus = { state: 'laden' } | { state: 'ok'; version: string } | { state: 'fehler' }

const SEITEN = {
  stammdaten: 'Stammdaten',
  stundenplan: 'Stundenplan',
  vertretung: 'Vertretung',
  klassenbuch: 'Klassenbuch',
  abrechnung: 'Abrechnung',
} as const
type Seite = keyof typeof SEITEN

export default function App() {
  const [status, setStatus] = useState<BackendStatus>({ state: 'laden' })
  const [schulen, setSchulen] = useState<Schule[]>([])
  const [schuleId, setSchuleId] = useState<number | null>(null)
  const [seite, setSeite] = useState<Seite>('stundenplan')

  useEffect(() => {
    api
      .get<{ version: string }>('/status')
      .then((data) => {
        setStatus({ state: 'ok', version: data.version })
        return api.get<Schule[]>('/schulen')
      })
      .then((liste) => {
        setSchulen(liste)
        if (liste.length > 0) setSchuleId(liste[0].id)
      })
      .catch(() => setStatus((s) => (s.state === 'ok' ? s : { state: 'fehler' })))
  }, [])

  const schule = schulen.find((s) => s.id === schuleId)

  return (
    <>
      <header>
        <h1>Schul-Organisator</h1>
        {schulen.length > 1 && (
          <select aria-label="Schule" value={schuleId ?? ''} onChange={(e) => setSchuleId(Number(e.target.value))}>
            {schulen.map((s) => (
              <option key={s.id} value={s.id}>
                {s.name}
              </option>
            ))}
          </select>
        )}
        {schule && schulen.length === 1 && <span className="schulname">{schule.name}</span>}
        <p role="status" className="status">
          {status.state === 'laden' && 'Verbinde mit dem Backend …'}
          {status.state === 'ok' && `Backend erreichbar (Version ${status.version})`}
          {status.state === 'fehler' && 'Backend nicht erreichbar'}
        </p>
      </header>
      {schule && (
        <nav>
          {(Object.keys(SEITEN) as Seite[]).map((s) => (
            <button key={s} className={s === seite ? 'aktiv' : ''} onClick={() => setSeite(s)}>
              {SEITEN[s]}
            </button>
          ))}
        </nav>
      )}
      <main>
        {status.state === 'ok' && schulen.length === 0 && (
          <p>Noch keine Schule angelegt. Für Demo-Daten im Ordner backend/ ausführen: php artisan db:seed</p>
        )}
        {schule && seite === 'stammdaten' && <Stammdaten schule={schule} />}
        {schule && seite === 'stundenplan' && <StundenplanSeite schule={schule} />}
        {schule && seite === 'vertretung' && <VertretungSeite schule={schule} />}
        {schule && seite === 'klassenbuch' && <Klassenbuch schule={schule} />}
        {schule && seite === 'abrechnung' && <Abrechnung schule={schule} />}
      </main>
    </>
  )
}
