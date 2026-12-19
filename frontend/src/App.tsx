import { useEffect, useState } from 'react'
import { api, type Schule } from './api'
import { Avatar, Meldung, NavEintrag, RollenBadge } from './design/Bausteine'
import { Logo, Symbol, type Symbolname } from './design/Symbole'
import { istNurSchueler, rechteAn, ROLLENNAMEN, type Aktion, type Ich } from './rechte'
import SchuelerApp from './schueler/SchuelerApp'
import Abrechnung from './seiten/Abrechnung'
import Glocke from './seiten/Glocke'
import Klassenbuch from './seiten/Klassenbuch'
import MeinTag from './seiten/MeinTag'
import Noten from './seiten/Noten'
import SchuelerVerwaltung from './seiten/SchuelerVerwaltung'
import Zugaenge from './seiten/Zugaenge'
import Stammdaten from './seiten/Stammdaten'
import StundenplanSeite from './seiten/StundenplanSeite'
import Uebersicht from './seiten/Uebersicht'
import VertretungSeite from './seiten/VertretungSeite'

type BackendStatus = { state: 'laden' } | { state: 'ok'; version: string } | { state: 'fehler' }

// Jede Seite erscheint nur, wenn die Rolle sie lesen darf (Rollenkonzept, #73).
// Die erste sichtbare Seite ist die Startseite: Übersicht für die Verwaltung, Mein Tag für Lehrkräfte.
const SEITEN: Record<string, { titel: string; recht: Aktion; symbol: Symbolname }> = {
  uebersicht: { titel: 'Übersicht', recht: 'uebersicht.lesen', symbol: 'uebersicht' },
  meintag: { titel: 'Mein Tag', recht: 'meintag.lesen', symbol: 'haus' },
  stundenplan: { titel: 'Stundenplan', recht: 'stundenplan.lesen', symbol: 'stundenplan' },
  vertretung: { titel: 'Vertretung', recht: 'vertretung.lesen', symbol: 'vertretung' },
  klassenbuch: { titel: 'Klassenbuch', recht: 'klassenbuch.lesen', symbol: 'klassenbuch' },
  noten: { titel: 'Noten', recht: 'noten.lesen', symbol: 'noten' },
  schueler: { titel: 'Schüler', recht: 'schueler.aendern', symbol: 'person' },
  zugaenge: { titel: 'Zugänge', recht: 'zugaenge.lesen', symbol: 'schluessel' },
  stammdaten: { titel: 'Stammdaten', recht: 'lehrkraefte.lesen', symbol: 'stammdaten' },
  abrechnung: { titel: 'Abrechnung', recht: 'abrechnung.lesen', symbol: 'abrechnung' },
}

export default function App({ abmelden }: { abmelden?: () => void }) {
  const [status, setStatus] = useState<BackendStatus>({ state: 'laden' })
  const [ich, setIch] = useState<Ich | null>(null)
  const [schulen, setSchulen] = useState<Schule[]>([])
  const [schuleId, setSchuleId] = useState<number | null>(null)
  const [seite, setSeite] = useState('')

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
  const hauptrolle = rechte?.rollen[0]
  const rollentext = rechte && rechte.rollen.length > 0 ? rechte.rollen.map((r) => ROLLENNAMEN[r]).join(', ') : ich?.betreiber ? 'Betreiber' : ''
  const name = ich ? (ich.name ?? ich.benutzername) : ''

  // Rollenweiche (#102): Schüler bekommen ihre eigene App, die Verwaltung wird gar nicht erst gezeigt.
  if (ich && istNurSchueler(ich)) return <SchuelerApp abmelden={abmelden} />

  return (
    <div className="rahmen">
      <aside className="seitenleiste">
        <div className="marke">
          <Logo />
          <div>
            <h1>Schul-Organisator</h1>
            {schulen.length > 1 ? (
              <select aria-label="Schule" value={schuleId ?? ''} onChange={(e) => setSchuleId(Number(e.target.value))}>
                {schulen.map((s) => (
                  <option key={s.id} value={s.id}>
                    {s.name}
                  </option>
                ))}
              </select>
            ) : (
              schule && <span className="marke-schule">{schule.name}</span>
            )}
          </div>
        </div>

        <nav className="hauptnavigation" aria-label="Hauptnavigation">
          {schule &&
            sichtbar.map((s) => (
              <NavEintrag
                key={s}
                symbol={SEITEN[s].symbol}
                text={SEITEN[s].titel}
                aktiv={s === aktuelleSeite}
                onClick={() => setSeite(s)}
              />
            ))}
        </nav>

        {ich && (
          <div className="person">
            <Avatar name={name} rolle={hauptrolle ?? (ich.betreiber ? 'betreiber' : undefined)} />
            <div>
              <div className="person-name">{name}</div>
              {rollentext && <div className="person-rolle">{rollentext}</div>}
            </div>
            {abmelden && (
              <button className="leise klein symbol" onClick={abmelden} aria-label="Abmelden" title="Abmelden">
                <Symbol name="abmelden" />
              </button>
            )}
          </div>
        )}
      </aside>

      <div className="inhalt">
        <div className="kopfleiste">
          <p role="status" className={`verbindung verbindung-${status.state}`}>
            {status.state === 'laden' && 'Verbinde mit dem Backend …'}
            {status.state === 'ok' && `Backend erreichbar (Version ${status.version})`}
            {status.state === 'fehler' && 'Backend nicht erreichbar'}
          </p>
          {ich && rollentext && (
            <>
              <span>Angemeldet als</span>
              <RollenBadge rolle={hauptrolle ?? 'betreiber'}>{rollentext}</RollenBadge>
            </>
          )}
          {schule && rechte?.darf('benachrichtigungen.lesen') && <Glocke key={schule.id} schuleId={schule.id} oeffne={setSeite} />}
        </div>

        <main>
          {ich && schulen.length === 0 && (
            <Meldung ton="info" titel={ich.betreiber ? 'Noch keine Schule angelegt' : 'Noch keiner Schule zugeordnet'}>
              {ich.betreiber
                ? 'Für Demo-Daten im Ordner backend/ ausführen: php artisan db:seed'
                : 'Ihr Zugang ist noch keiner Schule zugeordnet. Bitte wenden Sie sich an den Schul-Admin.'}
            </Meldung>
          )}
          {schule && rechte && aktuelleSeite === 'uebersicht' && (
            <Uebersicht schule={schule} rechte={rechte} name={name} oeffne={setSeite} />
          )}
          {schule && rechte && aktuelleSeite === 'meintag' && <MeinTag schule={schule} rechte={rechte} name={name} />}
          {schule && rechte && aktuelleSeite === 'stammdaten' && <Stammdaten schule={schule} rechte={rechte} />}
          {schule && rechte && aktuelleSeite === 'stundenplan' && <StundenplanSeite schule={schule} rechte={rechte} />}
          {schule && rechte && aktuelleSeite === 'vertretung' && <VertretungSeite schule={schule} rechte={rechte} />}
          {schule && rechte && aktuelleSeite === 'klassenbuch' && <Klassenbuch schule={schule} rechte={rechte} />}
          {schule && rechte && aktuelleSeite === 'abrechnung' && <Abrechnung schule={schule} />}
          {schule && rechte && aktuelleSeite === 'noten' && <Noten schule={schule} rechte={rechte} />}
          {schule && rechte && aktuelleSeite === 'schueler' && <SchuelerVerwaltung schule={schule} />}
          {schule && rechte && aktuelleSeite === 'zugaenge' && <Zugaenge schule={schule} rechte={rechte} />}
        </main>
      </div>
    </div>
  )
}
