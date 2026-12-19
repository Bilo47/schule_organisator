/** Schlichte Linien-Symbole (24er Raster, 1,8 px Strich), wie im Design-Mockup. */
const PFADE = {
  uebersicht: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
  stammdaten: 'M4 6c0-1.1 3.6-2 8-2s8 .9 8 2-3.6 2-8 2-8-.9-8-2zM4 6v6c0 1.1 3.6 2 8 2s8-.9 8-2V6M4 12v6c0 1.1 3.6 2 8 2s8-.9 8-2v-6',
  stundenplan: 'M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2zM4 10h16M8 2v4M16 2v4',
  vertretung: 'M4 8h13l-3-3M20 16H7l3 3',
  klassenbuch: 'M5 4h12a2 2 0 0 1 2 2v14H7a2 2 0 0 1-2-2zM9 9h6M9 13h4',
  abrechnung: 'M6 3h9l4 4v14H6zM9 12h7M9 16h7M9 8h3',
  glocke: 'M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4',
  abmelden: 'M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l-4-4 4-4M6 12h10',
  funken: 'M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M5.6 18.4l2.8-2.8M15.6 8.4l2.8-2.8',
  warnung: 'M12 4 2.5 20h19zM12 10v4M12 17.5v.5',
  pfeilRechts: 'M5 12h14M13 6l6 6-6 6',
  herunterladen: 'M12 4v11M7 10l5 5 5-5M5 20h14',
  kreuz: 'M6 6l12 12M18 6 6 18',
  plus: 'M12 5v14M5 12h14',
  menue: 'M4 7h16M4 12h16M4 17h16',
  haus: 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
  haken: 'M5 12.5l4.5 4.5L19 7.5',
  heute: 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
  noten: 'M4 20V10M10 20V4M16 20v-7M22 20H2',
  person: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
  fehlzeiten: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2',
  schluessel: 'M15 4a5 5 0 1 1-4.6 7L3 18.4V21h3v-2h2v-2h2l1.4-1.4A5 5 0 0 1 15 4zM16.5 7.5h.01',
} as const

export type Symbolname = keyof typeof PFADE

export function Symbol({ name, groesse = 20 }: { name: Symbolname; groesse?: number }) {
  return (
    <svg
      width={groesse}
      height={groesse}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.8}
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      focusable="false"
    >
      <path d={PFADE[name]} />
    </svg>
  )
}

/** Logo: vier Kacheln, eine davon koralle. */
export function Logo({ groesse = 34 }: { groesse?: number }) {
  return (
    <svg width={groesse} height={groesse} viewBox="0 0 34 34" aria-hidden="true">
      <rect width="34" height="34" rx="9" fill="#2F3FC8" />
      <rect x="8" y="8" width="8" height="8" rx="2" fill="#fff" />
      <rect x="18" y="8" width="8" height="8" rx="2" fill="#fff" opacity=".55" />
      <rect x="8" y="18" width="8" height="8" rx="2" fill="#fff" opacity=".55" />
      <rect x="18" y="18" width="8" height="8" rx="2" fill="#FF7A4D" />
    </svg>
  )
}
