import { useState, type FormEvent } from 'react'
import { api, bestaetigt, type Klasse, type Lehrkraft, type Schueler, type Schule, type ZugangEintrag } from '../api'
import { Karte, Leer, Meldung, RollenBadge, Seitenkopf } from '../design/Bausteine'
import { ROLLEN, ROLLENNAMEN, type Rechte, type Rolle } from '../rechte'
import { useDaten } from './useDaten'

/**
 * Zugänge der Schule: welcher Login (Benutzername aus der Anmeldung) welche Rolle hat und
 * mit welcher Lehrkraft oder welchem Schüler er verknüpft ist. Pflegen darf nur der Schul-Admin.
 */
export default function Zugaenge({ schule, rechte }: { schule: Schule; rechte: Rechte }) {
  const basis = `/schulen/${schule.id}`
  const darfAendern = rechte.darf('zugaenge.aendern')
  const zugaenge = useDaten<ZugangEintrag[]>(`${basis}/zugaenge`, [])
  const lehrkraefte = useDaten<Lehrkraft[]>(darfAendern ? `${basis}/lehrkraefte` : null, [])
  const klassen = useDaten<Klasse[]>(`${basis}/klassen`, [])
  const [rolle, setRolle] = useState<Rolle>('lehrkraft')
  const [klasseId, setKlasseId] = useState<number | null>(null)
  const aktiveKlasse = klasseId ?? klassen.daten[0]?.id ?? null
  const schueler = useDaten<Schueler[]>(darfAendern && rolle === 'schueler' && aktiveKlasse ? `${basis}/schueler?klasse_id=${aktiveKlasse}` : null, [])
  const [fehler, setFehler] = useState<string | null>(null)
  const [filter, setFilter] = useState('')

  async function ausfuehren(aktion: () => Promise<unknown>) {
    try {
      setFehler(null)
      await aktion()
      zugaenge.neuLaden()
      return true
    } catch (err) {
      setFehler((err as Error).message)
      return false
    }
  }

  function anlegen(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const fd = new FormData(formular)
    void ausfuehren(() =>
      api.post(`${basis}/zugaenge`, {
        benutzername: fd.get('benutzername'),
        rolle,
        lehrkraft_id: rolle === 'lehrkraft' ? Number(fd.get('lehrkraft_id')) : null,
        schueler_id: rolle === 'schueler' ? Number(fd.get('schueler_id')) : null,
      }),
    ).then((ok) => ok && formular.reset())
  }

  const klassenName = (id: number) => klassen.daten.find((k) => k.id === id)?.name ?? ''
  const sichtbar = zugaenge.daten.filter((z) => `${z.benutzername} ${z.schueler?.nachname ?? ''} ${z.lehrkraft?.kuerzel ?? ''}`.toLowerCase().includes(filter.toLowerCase()))

  return (
    <section>
      <Seitenkopf vorzeile="Wer sich anmelden darf und mit welcher Rolle" titel="Zugänge">
        <input type="search" placeholder="Suchen" aria-label="Zugänge durchsuchen" value={filter} onChange={(e) => setFilter(e.target.value)} />
      </Seitenkopf>
      {darfAendern && (
        <Karte titel="Zugang hinzufügen">
          <form className="formular-zeile" onSubmit={anlegen}>
            <input name="benutzername" placeholder="Benutzername" aria-label="Benutzername" required maxLength={100} pattern="[A-Za-z0-9._@\-]+" />
            <select aria-label="Rolle" value={rolle} onChange={(e) => setRolle(e.target.value as Rolle)}>
              {ROLLEN.map((r) => (
                <option key={r} value={r}>
                  {ROLLENNAMEN[r]}
                </option>
              ))}
            </select>
            {rolle === 'lehrkraft' && (
              <select name="lehrkraft_id" aria-label="Lehrkraft" required>
                {lehrkraefte.daten.map((l) => (
                  <option key={l.id} value={l.id}>
                    {l.kuerzel} · {l.vorname} {l.nachname}
                  </option>
                ))}
              </select>
            )}
            {rolle === 'schueler' && (
              <>
                <select aria-label="Klasse" value={aktiveKlasse ?? ''} onChange={(e) => setKlasseId(Number(e.target.value))}>
                  {klassen.daten.map((k) => (
                    <option key={k.id} value={k.id}>
                      {k.name}
                    </option>
                  ))}
                </select>
                <select name="schueler_id" aria-label="Schüler" required>
                  {schueler.daten.map((s) => (
                    <option key={s.id} value={s.id}>
                      {s.nachname}, {s.vorname}
                    </option>
                  ))}
                </select>
              </>
            )}
            <button className="primaer">Hinzufügen</button>
          </form>
          <p className="nebentext">
            Der Benutzername muss mit dem Konto in der Anmeldung übereinstimmen. Viele Schüler-Logins auf einmal gehen über den
            CSV-Import auf der Seite „Schüler“.
          </p>
        </Karte>
      )}
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      <Karte titel={`${sichtbar.length} Zugänge`} buendig>
        <div className="tabelle-rahmen">
          <table>
            <thead>
              <tr>
                <th>Benutzername</th>
                <th>Rolle</th>
                <th>Verknüpft mit</th>
                {darfAendern && <th />}
              </tr>
            </thead>
            <tbody>
              {sichtbar.map((z) => (
                <tr key={z.id}>
                  <td>{z.benutzername}</td>
                  <td>
                    <RollenBadge rolle={z.rolle}>{ROLLENNAMEN[z.rolle as Rolle] ?? z.rolle}</RollenBadge>
                  </td>
                  <td>
                    {z.lehrkraft && `Lehrkraft ${z.lehrkraft.kuerzel}`}
                    {z.schueler && `${z.schueler.vorname} ${z.schueler.nachname} (${klassenName(z.schueler.klasse_id)})`}
                  </td>
                  {darfAendern && (
                    <td>
                      <button
                        className="klein leise"
                        onClick={() =>
                          bestaetigt(`Zugang ${z.benutzername} (${ROLLENNAMEN[z.rolle as Rolle] ?? z.rolle}) entfernen?`) &&
                          void ausfuehren(() => api.delete(`${basis}/zugaenge/${z.id}`))
                        }
                      >
                        Entfernen
                      </button>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {sichtbar.length === 0 && <Leer>Keine Zugänge gefunden.</Leer>}
      </Karte>
    </section>
  )
}
