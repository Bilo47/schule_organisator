/** Pastell-Fachfarben aus dem Design: Fläche, Text und Akzent (linker Rand). */
export type Fachfarbe = { flaeche: string; text: string; akzent: string }

const PALETTE = {
  blau: { flaeche: '#E1E8FF', text: '#1E2C6B', akzent: '#4C6EF5' },
  violett: { flaeche: '#E6E3FF', text: '#2E2370', akzent: '#7B6CF0' },
  orange: { flaeche: '#FFE6D6', text: '#7A3410', akzent: '#F08A4B' },
  gruen: { flaeche: '#DDF3E6', text: '#145C38', akzent: '#3FAF77' },
  gelb: { flaeche: '#FFF1C2', text: '#6B5200', akzent: '#E2B100' },
  rosa: { flaeche: '#FBE0F0', text: '#7A1E52', akzent: '#D9559D' },
  braun: { flaeche: '#EFE3D6', text: '#5A3A17', akzent: '#A9753F' },
  tuerkis: { flaeche: '#D7F1F5', text: '#0F5560', akzent: '#2BA5B8' },
  lila: { flaeche: '#F3E1FF', text: '#52207A', akzent: '#A65DE0' },
  grau: { flaeche: '#E8EDF2', text: '#2E3A48', akzent: '#7A8A9E' },
  oliv: { flaeche: '#E4F4D2', text: '#35571A', akzent: '#79B23C' },
} satisfies Record<string, Fachfarbe>

type Farbname = keyof typeof PALETTE

// Bekannte Fächer bekommen immer dieselbe Farbe, egal ob als Name oder Kürzel gespeichert.
const BEKANNT: [RegExp, Farbname][] = [
  [/^(de|deu|deutsch)/i, 'blau'],
  [/^(ma|mat|mathe)/i, 'violett'],
  [/^(en|eng|englisch)/i, 'orange'],
  [/^(bi|bio)/i, 'gruen'],
  [/^(sp|spo|sport)/i, 'gelb'],
  [/^(ku|kun|kunst)/i, 'rosa'],
  [/^(ge|ges|gesch)/i, 'braun'],
  [/^(ph|phy)/i, 'tuerkis'],
  [/^(mu|mus)/i, 'lila'],
  [/^(re|rel|ethik|wn|werte)/i, 'grau'],
  [/^(ek|erd|geo)/i, 'oliv'],
  [/^(ch|che)/i, 'tuerkis'],
  [/^(in|inf|it|edv|fi)/i, 'blau'],
  [/^(wi|wir|bwl|pol)/i, 'braun'],
]

const REIHE = Object.keys(PALETTE) as Farbname[]

/** Liefert die Farbe eines Fachs. Unbekannte Fächer bekommen eine feste Farbe aus ihrem Kürzel. */
export function fachFarbe(fach: { kuerzel?: string; name?: string } | string): Fachfarbe {
  const kandidaten = typeof fach === 'string' ? [fach] : [fach.name ?? '', fach.kuerzel ?? '']
  for (const text of kandidaten) {
    const treffer = BEKANNT.find(([muster]) => muster.test(text.trim()))
    if (treffer) return PALETTE[treffer[1]]
  }
  const schluessel = (typeof fach === 'string' ? fach : (fach.kuerzel ?? fach.name ?? '')).toUpperCase()
  let summe = 0
  for (const zeichen of schluessel) summe = (summe * 31 + zeichen.charCodeAt(0)) >>> 0
  return PALETTE[REIHE[summe % REIHE.length]]
}
