import { describe, expect, it } from 'vitest'
import { fachFarbe } from './fachfarben'

describe('fachFarbe', () => {
  it('gibt einem Fach als Name und als Kürzel dieselbe Farbe', () => {
    expect(fachFarbe({ name: 'Mathematik' })).toEqual(fachFarbe({ kuerzel: 'MA' }))
    expect(fachFarbe('Deutsch')).toEqual(fachFarbe({ kuerzel: 'DE', name: 'Deutsch' }))
  })

  it('gibt unbekannten Fächern immer dieselbe Farbe', () => {
    expect(fachFarbe({ kuerzel: 'LF7' })).toEqual(fachFarbe({ kuerzel: 'LF7' }))
    expect(fachFarbe({ kuerzel: 'LF7' }).flaeche).toMatch(/^#[0-9A-F]{6}$/)
  })
})
