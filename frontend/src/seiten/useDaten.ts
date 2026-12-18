import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'

/** Lädt Daten von der API und bietet ein "neu laden" nach Änderungen. */
export function useDaten<T>(pfad: string | null, start: T) {
  const [daten, setDaten] = useState<T>(start)
  const [fehler, setFehler] = useState<string | null>(null)
  const [version, setVersion] = useState(0)

  useEffect(() => {
    if (!pfad) return
    let abgebrochen = false
    api
      .get<T>(pfad)
      .then((d) => {
        if (!abgebrochen) {
          setDaten(d)
          setFehler(null)
        }
      })
      .catch((e: Error) => !abgebrochen && setFehler(e.message))
    return () => {
      abgebrochen = true
    }
  }, [pfad, version])

  const neuLaden = useCallback(() => setVersion((v) => v + 1), [])
  return { daten, fehler, neuLaden }
}
