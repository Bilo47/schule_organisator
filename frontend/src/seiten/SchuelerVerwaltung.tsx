import { useState, type FormEvent } from 'react'
import { api, bestaetigt, type ImportErgebnis, type Klasse, type Schueler, type Schule } from '../api'
import { Chip, Karte, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import { useDaten } from './useDaten'

/** Schülerinnen und Schüler pflegen (Schuladmin, Sekretariat). Später auch per Import aus Untis/CSV (#105). */
export default function SchuelerVerwaltung({ schule }: { schule: Schule }) {
  const basis = `/schulen/${schule.id}`
  const klassen = useDaten<Klasse[]>(`${basis}/klassen`, [])
  const [klasseId, setKlasseId] = useState<number | null>(null)
  const aktiveKlasse = klasseId ?? klassen.daten[0]?.id ?? null
  const schueler = useDaten<Schueler[]>(aktiveKlasse ? `${basis}/schueler?klasse_id=${aktiveKlasse}` : null, [])
  const [fehler, setFehler] = useState<string | null>(null)

  async function ausfuehren(aktion: () => Promise<unknown>) {
    try {
      setFehler(null)
      await aktion()
      schueler.neuLaden()
    } catch (err) {
      setFehler((err as Error).message)
    }
  }

  function anlegen(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const formular = e.currentTarget
    const fd = new FormData(formular)
    void ausfuehren(async () => {
      await api.post(`${basis}/schueler`, {
        klasse_id: aktiveKlasse,
        vorname: fd.get('vorname'),
        nachname: fd.get('nachname'),
        kennung: fd.get('kennung') || null,
      })
      formular.reset()
    })
  }

  return (
    <section>
      <Seitenkopf vorzeile="Stammdaten" titel="Schülerinnen und Schüler">
        <select aria-label="Klasse" value={aktiveKlasse ?? ''} onChange={(e) => setKlasseId(Number(e.target.value))}>
          {klassen.daten.map((k) => (
            <option key={k.id} value={k.id}>
              {k.name}
            </option>
          ))}
        </select>
      </Seitenkopf>
      {aktiveKlasse && (
        <Karte titel="Schüler hinzufügen">
        <form className="formular-zeile" onSubmit={anlegen}>
          <input name="vorname" placeholder="Vorname" aria-label="Vorname" required maxLength={100} />
          <input name="nachname" placeholder="Nachname" aria-label="Nachname" required maxLength={100} />
          <input name="kennung" placeholder="Kennung (optional)" aria-label="Kennung" maxLength={50} />
          <button className="primaer">Hinzufügen</button>
        </form>
        </Karte>
      )}
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      <Import schule={schule} fertig={schueler.neuLaden} />
      <Karte titel="Klassenliste" buendig>
      <div className="tabelle-rahmen">
      <table>
        <thead>
          <tr>
            <th>Nachname</th>
            <th>Vorname</th>
            <th>Kennung</th>
            <th />
          </tr>
        </thead>
        <tbody>
          {schueler.daten.map((s) => (
            <tr key={s.id}>
              <td>{s.nachname}</td>
              <td>{s.vorname}</td>
              <td>{s.kennung}</td>
              <td>
                <button
                  className="klein leise"
                  onClick={() =>
                    bestaetigt(`${s.vorname} ${s.nachname} wirklich entfernen?`) && void ausfuehren(() => api.delete(`${basis}/schueler/${s.id}`))
                  }
                >
                  Entfernen
                </button>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      </div>
      {schueler.daten.length === 0 && <Leer>In dieser Klasse sind noch keine Schüler angelegt.</Leer>}
      </Karte>
    </section>
  )
}

const AKTIONEN: Record<ImportErgebnis['zeilen'][number]['aktion'], { text: string; ton: 'erfolg' | 'primaer' | 'neutral' }> = {
  neu: { text: 'neu', ton: 'erfolg' },
  aktualisiert: { text: 'wird aktualisiert', ton: 'primaer' },
  unveraendert: { text: 'unverändert', ton: 'neutral' },
}

/** Schülerliste als CSV einlesen: erst prüfen (Probelauf), dann übernehmen. */
function Import({ schule, fertig }: { schule: Schule; fertig: () => void }) {
  const [csv, setCsv] = useState<string | null>(null)
  const [dateiname, setDateiname] = useState('')
  const [ergebnis, setErgebnis] = useState<ImportErgebnis | null>(null)
  const [fehler, setFehler] = useState<string | null>(null)
  const [laeuft, setLaeuft] = useState(false)

  async function senden(probelauf: boolean) {
    if (!csv) return
    setLaeuft(true)
    setFehler(null)
    try {
      const antwort = await api.post<ImportErgebnis>(`/schulen/${schule.id}/schueler-import`, { csv, probelauf })
      setErgebnis(antwort)
      if (!probelauf) fertig()
    } catch (err) {
      setErgebnis(null)
      setFehler((err as Error).message)
    } finally {
      setLaeuft(false)
    }
  }

  return (
    <Karte titel="Schülerliste importieren (CSV)">
      <p className="nebentext">
        Kopfzeile mit den Spalten Nachname, Vorname, Klasse, optional Kennung und Benutzername (Trennzeichen Semikolon, Komma oder
        Tab). Mit Kennung werden vorhandene Schüler aktualisiert, mit Benutzername wird gleich der Login verknüpft. Bei Fehlern wird
        nichts gespeichert.
      </p>
      <div className="formular-zeile">
        <input
          type="file"
          accept=".csv,.txt,text/csv"
          aria-label="CSV-Datei"
          onChange={async (e) => {
            const datei = e.target.files?.[0]
            setErgebnis(null)
            setFehler(null)
            setDateiname(datei?.name ?? '')
            setCsv(datei ? await datei.text() : null)
          }}
        />
        <button type="button" disabled={!csv || laeuft} onClick={() => void senden(true)}>
          Prüfen
        </button>
        {ergebnis?.probelauf && (
          <button type="button" className="primaer" disabled={laeuft} onClick={() => void senden(false)}>
            Jetzt importieren
          </button>
        )}
      </div>
      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      {ergebnis && (
        <>
          <Meldung ton={ergebnis.probelauf ? 'info' : 'erfolg'} titel={ergebnis.probelauf ? `Probelauf für ${dateiname}` : 'Import abgeschlossen'}>
            {ergebnis.neu} neu, {ergebnis.aktualisiert} aktualisiert, {ergebnis.unveraendert} unverändert, {ergebnis.logins} neue Logins.
            {ergebnis.probelauf && ' Es wurde noch nichts gespeichert.'}
          </Meldung>
          {ergebnis.probelauf && (
            <div className="tabelle-rahmen">
              <table>
                <thead>
                  <tr>
                    <th>Zeile</th>
                    <th>Name</th>
                    <th>Klasse</th>
                    <th>Login</th>
                    <th>Was passiert</th>
                  </tr>
                </thead>
                <tbody>
                  {ergebnis.zeilen.map((z) => (
                    <tr key={z.zeile}>
                      <td>{z.zeile}</td>
                      <td>
                        {z.nachname}, {z.vorname}
                      </td>
                      <td>{z.klasse}</td>
                      <td>{z.benutzername}</td>
                      <td>
                        <Chip ton={AKTIONEN[z.aktion].ton}>{AKTIONEN[z.aktion].text}</Chip>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </>
      )}
    </Karte>
  )
}
