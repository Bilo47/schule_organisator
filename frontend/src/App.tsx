import { useEffect, useState } from 'react'
import { api, type Schule } from './api'
import { istNurSchueler, rechteAn, ROLLENNAMEN, type Aktion, type Ich } from './rechte'
import SchuelerApp from './schueler/SchuelerApp'
import Abrechnung from './seiten/Abrechnung'
import Klassenbuch from './seiten/Klassenbuch'
import Noten from './seiten/Noten'
import SchuelerVerwaltung from './seiten/SchuelerVerwaltung'
import Stammdaten from './seiten/Stammdaten'
import StundenplanSeite from './seiten/StundenplanSeite'
import VertretungSeite from './seiten/VertretungSeite'

type BackendStatus = { state: 'laden' } | { state: 'ok'; version: string } | { state: 'fehler' }

// Jede Seite erscheint nur, wenn die Rolle sie lesen darf (Rollenkonzept, #73).
const SEITEN: Record<string, { titel: string; recht: Aktion }> = {
  stammdaten: { titel: 'Stammdaten', recht: 'lehrkraefte.lesen' },
  stundenplan: { titel: 'Stundenplan', recht: 'stundenplan.lesen' },
  vertretung: { titel: 'Vertretung', recht: 'vertretung.lesen' },
  klassenbuch: { titel: 'Klassenbuch', recht: 'klassenbuch.lesen' },
  noten: { titel: 'Noten', recht: 'noten.lesen' },
  schueler: { titel: 'Schüler', recht: 'schueler.aendern' },
  abrechnung: { titel: 'Abrechnung', recht: 'abrechnung.lesen' },
}

export default function App({ abmelden }: { abmelden?: () => void }) {
  const [status, setStatus] = useState<BackendStatus>({ state: 'laden' })
  const [ich, setIch] = useState<Ich | null>(null)
  const [schulen, setSchulen] = useState<Schule[]>([])
  const [schuleId, setSchuleId] = useState<number | null>(null)
  const [seite, setSeite] = useState('stundenplan')

  useEffect(() => {
    api
      .get<{ version: string }>('/status')
      .then((data) => {
        setStatus({ state: 'ok', version: data.version })
        return Promise.all([api.get<Ich>('/me'), api.get<Schule[]>('/schulen')])
      })
      .then(([me, liste]) => {
        setIch(me)
        setSchulen(liste)
        if (liste.length > 0) setSchuleId(liste[0].id)
      })
      .catch(() => setStatus((s) => (s.state === 'ok' ? s : { state: 'fehler' })))
  }, [])

  const schule = schulen.find((s) => s.id === schuleId)
  const rechte = ich && schule ? rechteAn(ich, schule.id) : null
  const sichtbar = rechte ? Object.keys(SEITEN).filter((s) => rechte.darf(SEITEN[s].recht)) : []
  const aktuelleSeite = sichtbar.includes(seite) ? seite : sichtbar[0]

  // Rollenweiche (#102): Schüler bekommen ihre eigene App, die Verwaltung wird gar nicht erst gezeigt.
  if (ich && istNurSchueler(ich)) return <SchuelerApp abmelden={abmelden} />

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
        {ich && (
          <span className="benutzer">
            {ich.name ?? ich.benutzername}
            {rechte && rechte.rollen.length > 0 && ` (${rechte.rollen.map((r) => ROLLENNAMEN[r]).join(', ')})`}
            {abmelden && (
              <button className="klein" onClick={abmelden}>
                Abmelden
              </button>
            )}
          </span>
        )}
        <p role="status" className="status">
          {status.state === 'laden' && 'Verbinde mit dem Backend …'}
          {status.state === 'ok' && `Backend erreichbar (Version ${status.version})`}
          {status.state === 'fehler' && 'Backend nicht erreichbar'}
        </p>
      </header>
      {schule && sichtbar.length > 0 && (
        <nav>
          {sichtbar.map((s) => (
            <button key={s} className={s === aktuelleSeite ? 'aktiv' : ''} onClick={() => setSeite(s)}>
              {SEITEN[s].titel}
            </button>
          ))}
        </nav>
      )}
      <main>
        {ich && schulen.length === 0 && (
          <p>
            {ich.betreiber
              ? 'Noch keine Schule angelegt. Für Demo-Daten im Ordner backend/ ausführen: php artisan db:seed'
              : 'Ihr Zugang ist noch keiner Schule zugeordnet. Bitte wenden Sie sich an den Schul-Admin.'}
          </p>
        )}
        {schule && rechte && aktuelleSeite === 'stammdaten' && <Stammdaten schule={schule} rechte={rechte} />}
        {schule && rechte && aktuelleSeite === 'stundenplan' && <StundenplanSeite schule={schule} rechte={rechte} />}
        {schule && rechte && aktuelleSeite === 'vertretung' && <VertretungSeite schule={schule} rechte={rechte} />}
        {schule && rechte && aktuelleSeite === 'klassenbuch' && <Klassenbuch schule={schule} rechte={rechte} />}
        {schule && rechte && aktuelleSeite === 'abrechnung' && <Abrechnung schule={schule} />}
        {schule && rechte && aktuelleSeite === 'noten' && <Noten schule={schule} rechte={rechte} />}
        {schule && rechte && aktuelleSeite === 'schueler' && <SchuelerVerwaltung schule={schule} />}
      </main>
    </>
  )
}
