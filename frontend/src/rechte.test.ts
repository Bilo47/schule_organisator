import { describe, expect, it } from 'vitest'
import { istNurSchueler, rechteAn, type Aktion, type Ich } from './rechte'

const ich: Ich = {
  benutzername: 'mia',
  name: null,
  betreiber: false,
  zugaenge: [
    { schule_id: 1, rolle: 'lehrkraft', lehrkraft_id: 9 },
    { schule_id: 2, rolle: 'sekretariat', lehrkraft_id: null },
  ],
}

describe('rechteAn', () => {
  it('gilt pro Schule', () => {
    const a = rechteAn(ich, 1)
    expect(a.nurLehrkraft).toBe(true)
    expect(a.lehrkraftId).toBe(9)
    expect(a.darf('klassenbuch.aendern')).toBe(true)
    expect(a.darf('lehrkraefte.lesen')).toBe(false)

    const b = rechteAn(ich, 2)
    expect(b.nurLehrkraft).toBe(false)
    expect(b.darf('klassenbuch.lesen')).toBe(false)
    expect(b.darf('abwesenheit.melden')).toBe(true)
  })

  it('ohne Zugang darf man nichts', () => {
    expect(rechteAn(ich, 3).darf('stundenplan.lesen')).toBe(false)
  })

  it('Schüler dürfen keine Verwaltungsaktion', () => {
    const lara: Ich = { benutzername: 'schueler', name: 'Lara', betreiber: false, zugaenge: [{ schule_id: 1, rolle: 'schueler', lehrkraft_id: null, schueler_id: 1 }] }
    expect(istNurSchueler(lara)).toBe(true)
    expect(istNurSchueler(ich)).toBe(false)
    const r = rechteAn(lara, 1)
    const aktionen: Aktion[] = ['stundenplan.lesen', 'klassenbuch.lesen', 'schueler.lesen', 'noten.lesen', 'fehlzeiten.lesen']
    expect(aktionen.some((a) => r.darf(a))).toBe(false)
  })
})
