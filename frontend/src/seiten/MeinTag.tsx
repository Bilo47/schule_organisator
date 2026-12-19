import { useEffect, useState, type FormEvent } from 'react'
import { Chip, Karte, Kennzahl, Leer, Meldung, Seitenkopf } from '../design/Bausteine'
import { fachFarbe } from '../design/fachfarben'
import { Symbol } from '../design/Symbole'
import { api, type MeineStunde, type MeinTag as MeinTagDaten, type Schueler, type Schule } from '../api'
import type { Rechte } from '../rechte'
import { useDaten } from './useDaten'
import { gruss, heuteOrt, minuten, tagLang } from './zeit'

const LEER: MeinTagDaten | null = null

type Zeile = { frei: true; stunde: number; beginn: string | null } | ({ frei: false } & MeineStunde)

/** Lücken zwischen der ersten und der letzten Stunde werden als Freistunde gezeigt. */
function mitFreistunden(stunden: MeineStunde[], zeiten: Record<number, string | null>): Zeile[] {
  if (stunden.length === 0) return []
  const zeilen: Zeile[] = []
  const erste = stunden[0].stunde
  const letzte = stunden[stunden.length - 1].stunde
  for (let s = erste; s <= letzte; s++) {
    const hier = stunden.filter((x) => x.stunde === s)
    if (hier.length === 0) zeilen.push({ frei: true, stunde: s, beginn: zeiten[s] ?? null })
    hier.forEach((x) => zeilen.push({ frei: false, ...x }))
  }
  return zeilen
}

function laeuftGerade(s: MeineStunde, datum: string, jetzt: Date): boolean {
  if (datum !== heuteOrt(jetzt) || !s.beginn || !s.ende) return false
  const m = jetzt.getHours() * 60 + jetzt.getMinutes()
  return m >= minuten(s.beginn) && m < minuten(s.ende)
}

/**
 * Startseite der Lehrkraft (Design-Mockup „Mein Tag“): eigene Stunden und Vertretungen des Tages,
 * rechts das Klassenbuch der gewählten Stunde.
 */
export default function MeinTag({ schule, rechte, name }: { schule: Schule; rechte: Rechte; name: string }) {
  const [datum, setDatum] = useState(heuteOrt())
  const { daten, fehler, neuLaden } = useDaten(`/schulen/${schule.id}/mein-tag?datum=${datum}`, LEER)
  const [gewaehlt, setGewaehlt] = useState<string | null>(null)
  // Uhrzeit für „Läuft gerade“, jede Minute aktualisiert.
  const [jetzt, setJetzt] = useState(() => new Date())
  useEffect(() => {
    const timer = window.setInterval(() => setJetzt(new Date()), 60_000)
    return () => window.clearInterval(timer)
  }, [])

  if (!rechte.lehrkraftId) {
    return (
      <section>
        <Seitenkopf vorzeile={tagLang(datum)} titel={`${gruss()}, ${name}`} />
        <Meldung ton="info" titel="Noch keiner Lehrkraft zugeordnet">
          Ihr Zugang ist noch mit keinem Lehrkraft-Datensatz verknüpft. Bitte wenden Sie sich an den Schul-Admin.
        </Meldung>
      </section>
    )
  }

  const stunden = daten?.stunden ?? []
  const schluessel = (s: MeineStunde) => `${s.planstunde_id}-${s.art}`
  const zeiten: Record<number, string | null> = { ...daten?.zeitraster, ...Object.fromEntries(stunden.map((s) => [s.stunde, s.beginn])) }
  const zeilen = mitFreistunden(stunden, zeiten)
  const gehalten = stunden.filter((s) => s.status === null)
  // Vorauswahl: die laufende Stunde, sonst die erste ohne Eintrag, sonst die erste.
  const vorauswahl =
    gehalten.find((s) => laeuftGerade(s, datum, jetzt)) ?? gehalten.find((s) => s.eintrag_offen) ?? gehalten[0]
  const auswahl = stunden.find((s) => schluessel(s) === gewaehlt) ?? vorauswahl
  const vertretungen = stunden.filter((s) => s.art === 'vertretung').length
  const monat = new Date(`${datum}T12:00:00`).toLocaleDateString('de-DE', { month: 'long' })

  return (
    <section>
      <Seitenkopf
        vorzeile={`${tagLang(datum)} · ${stunden.length === 1 ? '1 Stunde' : `${stunden.length} Stunden`}${vertretungen ? `, davon ${vertretungen} ${vertretungen === 1 ? 'Vertretung' : 'Vertretungen'}` : ''}`}
        titel={`${gruss()}, ${name}`}
      >
        <label className="feld feld-zeile">
          Datum{' '}
          <input
            type="date"
            value={datum}
            onChange={(e) => {
              setDatum(e.target.value)
              setGewaehlt(null)
            }}
          />
        </label>
      </Seitenkopf>

      {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
      {daten?.abwesend && (
        <Meldung ton="info" titel="Sie sind an diesem Tag abwesend gemeldet">
          Die Stundenplanung kümmert sich um Ihre Stunden.
        </Meldung>
      )}

      <div className="kennzahlen kennzahlen-klein">
        <Kennzahl bezeichnung={`Zusatzstunden ${monat}`} wert={`+${daten?.zusatzstunden_im_monat ?? 0} Std.`} />
        <Kennzahl
          bezeichnung="Offene Einträge"
          wert={daten?.offene_eintraege ?? 0}
          ton={daten && daten.offene_eintraege > 0 ? 'dringend' : undefined}
        />
      </div>

      <div className="spalten spalten-mein-tag">
        <div>
          <h3 className="abschnitt-titel">Mein Tag</h3>
          {daten && zeilen.length === 0 && <Leer>An diesem Tag haben Sie keinen Unterricht.</Leer>}
          <ol className="tagesliste">
            {zeilen.map((z) =>
              z.frei ? (
                <li key={`frei-${z.stunde}`} className="tagesstunde tagesstunde-frei">
                  <span className="tagesstunde-nr">{z.stunde}</span>
                  <span className="tagesstunde-zeit">{z.beginn}</span>
                  <span>Freistunde</span>
                </li>
              ) : (
                <li key={schluessel(z)}>
                  <button
                    type="button"
                    className={`tagesstunde ${laeuftGerade(z, datum, jetzt) ? 'tagesstunde-jetzt' : ''} ${z.status ? 'tagesstunde-weg' : ''}`}
                    aria-pressed={auswahl ? schluessel(auswahl) === schluessel(z) : false}
                    onClick={() => setGewaehlt(schluessel(z))}
                  >
                    <span className="tagesstunde-nr">{z.stunde}</span>
                    <span className="tagesstunde-zeit">{z.beginn}</span>
                    <span className="tagesstunde-balken" style={{ background: fachFarbe(z.fach).akzent }} />
                    <span className="tagesstunde-text">
                      <b>
                        {z.klasse.name} · {z.fach.name}
                      </b>
                      <span>
                        Raum {z.raum?.name ?? '–'}
                        {z.fuer && ` · für ${z.fuer}`}
                        {z.vertreten_durch && ` · übernimmt ${z.vertreten_durch}`}
                      </span>
                    </span>
                    <span className="tagesstunde-marke">
                      {laeuftGerade(z, datum, jetzt) && z.status === null ? (
                        <Chip ton="erfolg">Läuft gerade</Chip>
                      ) : z.art === 'vertretung' ? (
                        <Chip ton="dringend">Vertretung</Chip>
                      ) : z.status === 'entfaellt' ? (
                        <Chip>Entfällt</Chip>
                      ) : z.status === 'vertreten' ? (
                        <Chip>Wird vertreten</Chip>
                      ) : z.status === 'ungeregelt' ? (
                        <Chip ton="warnung">Noch nicht geregelt</Chip>
                      ) : z.klassenbuch ? (
                        <span className="tagesstunde-erledigt" title="Klassenbuch ausgefüllt">
                          <Symbol name="haken" groesse={18} />
                        </span>
                      ) : z.eintrag_offen ? (
                        <Chip ton="warnung">Eintrag fehlt</Chip>
                      ) : null}
                    </span>
                  </button>
                </li>
              ),
            )}
          </ol>
        </div>

        {auswahl && auswahl.status === null && (
          <KlassenbuchKarte key={`${datum}-${schluessel(auswahl)}`} schule={schule} datum={datum} stunde={auswahl} gespeichert={neuLaden} />
        )}
      </div>
    </section>
  )
}

function KlassenbuchKarte({
  schule,
  datum,
  stunde,
  gespeichert,
}: {
  schule: Schule
  datum: string
  stunde: MeineStunde
  gespeichert: () => void
}) {
  const [fehler, setFehler] = useState<string | null>(null)
  const [erfolg, setErfolg] = useState(false)
  const schueler = useDaten<Schueler[]>(`/schulen/${schule.id}/schueler?klasse_id=${stunde.klasse.id}`, [])
  const [fehlende, setFehlende] = useState<number[]>(stunde.klassenbuch?.fehlende_schueler ?? [])
  const umschalten = (id: number) => {
    setErfolg(false)
    setFehlende((f) => (f.includes(id) ? f.filter((x) => x !== id) : [...f, id]))
  }

  async function speichern(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    try {
      setFehler(null)
      await api.post(`/schulen/${schule.id}/klassen/${stunde.klasse.id}/klassenbuch`, {
        datum,
        stunde: stunde.stunde,
        fach_id: stunde.fach.id,
        thema: fd.get('thema'),
        hausaufgaben: fd.get('hausaufgaben') || null,
        // Nur mitschicken, wenn die Klasse Schüler hat; sonst bleibt ein vorhandener Stand unverändert.
        ...(schueler.daten.length > 0 ? { fehlende_schueler: fehlende } : {}),
      })
      setErfolg(true)
      gespeichert()
    } catch (err) {
      setFehler((err as Error).message)
    }
  }

  return (
    <Karte className="klassenbuch-karte">
      <p className="seitenkopf-vorzeile">
        Klassenbuch · {stunde.stunde}. Stunde{stunde.beginn && stunde.ende && ` · ${stunde.beginn} bis ${stunde.ende}`}
      </p>
      <h3 className="klassenbuch-titel">
        {stunde.klasse.name} {stunde.fach.name}
      </h3>
      <form className="formular-spalte" onSubmit={speichern} onChange={() => setErfolg(false)}>
        <div className="zwei">
          <label className="feld">
            Thema der Stunde
            <input name="thema" defaultValue={stunde.klassenbuch?.thema ?? ''} maxLength={255} required />
          </label>
          <label className="feld">
            Hausaufgabe
            <input name="hausaufgaben" defaultValue={stunde.klassenbuch?.hausaufgaben ?? ''} maxLength={2000} />
          </label>
        </div>
        <div className="anwesenheit">
          <div className="anwesenheit-kopf">
            <strong>
              Anwesenheit
              {schueler.daten.length > 0 && ` · ${schueler.daten.length - fehlende.length} von ${schueler.daten.length} da`}
            </strong>
            <span className="legende">
              <span className="legende-da">Da</span>
              <span className="legende-fehlt">Fehlt</span>
            </span>
          </div>
          {schueler.daten.length === 0 ? (
            <p className="nebentext" style={{ margin: 0 }}>
              Für diese Klasse sind noch keine Schülerinnen und Schüler angelegt.
            </p>
          ) : (
            <>
              <p className="nebentext" style={{ margin: 0 }}>
                Antippen wechselt zwischen da und fehlt. Ein Grund wird nicht erfasst.
              </p>
              <div className="anwesenheit-raster">
                {schueler.daten.map((s) => {
                  const fehlt = fehlende.includes(s.id)
                  return (
                    <button
                      key={s.id}
                      type="button"
                      className={`anwesenheit-person ${fehlt ? 'fehlt' : ''}`}
                      aria-pressed={fehlt}
                      aria-label={`${s.vorname} ${s.nachname}: ${fehlt ? 'fehlt' : 'da'}`}
                      onClick={() => umschalten(s.id)}
                    >
                      <span className="anwesenheit-punkt" aria-hidden="true" />
                      {s.vorname} {s.nachname.charAt(0)}.
                    </button>
                  )
                })}
              </div>
            </>
          )}
        </div>
        {fehler && <Meldung ton="fehler">{fehler}</Meldung>}
        {erfolg && <Meldung ton="erfolg">Eintrag gespeichert.</Meldung>}
        <div className="knopfzeile">
          <button className="primaer">
            <Symbol name="haken" groesse={18} />
            {stunde.klassenbuch ? 'Eintrag aktualisieren' : 'Eintrag abschließen'}
          </button>
        </div>
      </form>
    </Karte>
  )
}
