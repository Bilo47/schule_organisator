// Kleine Helfer für Datum und Uhrzeit in der Oberfläche (immer deutsche Schreibweise, Ortszeit).

/** Heutiges Datum als JJJJ-MM-TT in Ortszeit (nicht UTC, sonst springt es kurz nach Mitternacht falsch). */
export function heuteOrt(jetzt = new Date()): string {
  const zwei = (n: number) => String(n).padStart(2, '0')
  return `${jetzt.getFullYear()}-${zwei(jetzt.getMonth() + 1)}-${zwei(jetzt.getDate())}`
}

export function tagLang(datum: string): string {
  return new Date(`${datum}T12:00:00`).toLocaleDateString('de-DE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}

export function tagKurz(datum: string): string {
  return new Date(`${datum}T12:00:00`).toLocaleDateString('de-DE', { weekday: 'short', day: '2-digit', month: '2-digit' })
}

export function uhrzeit(iso: string): string {
  return new Date(iso).toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' })
}

export function gruss(jetzt = new Date()): string {
  const h = jetzt.getHours()
  return h < 11 ? 'Guten Morgen' : h < 18 ? 'Guten Tag' : 'Guten Abend'
}

/** "14:05" ins Minuten-Format, um Stunden mit der aktuellen Uhrzeit zu vergleichen. */
export function minuten(zeit: string): number {
  const [h, m] = zeit.split(':').map(Number)
  return h * 60 + m
}

export function vonBis(von: string, bis: string, datum: string): string {
  if (von === bis) return 'nur heute'
  if (bis === datum) return 'bis heute'
  return `bis ${tagKurz(bis)}`
}
