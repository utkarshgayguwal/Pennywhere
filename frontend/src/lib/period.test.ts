import { describe, expect, it } from 'vitest'
import { periodAround, periodName, shiftPeriod, weeksOf } from './period'

describe('periodAround', () => {
  it.each([
    ['month', '2026-02-10', '2026-02-01', '2026-02-28'],
    ['month', '2028-02-29', '2028-02-01', '2028-02-29'],
    ['quarter', '2026-12-26', '2026-10-01', '2026-12-31'],
    ['half_year', '2026-03-15', '2025-10-01', '2026-03-31'],
    ['year', '2026-12-31', '2026-01-01', '2026-12-31'],
  ] as const)('%s of %s', (range, date, from, to) => {
    expect(periodAround(range, date)).toEqual({ from, to })
  })
})

describe('shiftPeriod', () => {
  it('crosses a year', () => {
    expect(shiftPeriod('month', { from: '2026-01-01', to: '2026-01-31' }, -1)).toEqual({ from: '2025-12-01', to: '2025-12-31' })
    expect(shiftPeriod('quarter', { from: '2026-10-01', to: '2026-12-31' }, 1)).toEqual({ from: '2027-01-01', to: '2027-03-31' })
  })
})

describe('periodName', () => {
  it('is short for whole months and exact for anything else', () => {
    expect(periodName({ from: '2026-04-01', to: '2026-04-30' })).toBe('Apr 2026')
    expect(periodName({ from: '2026-04-01', to: '2026-06-30' })).toBe('Apr 2026 to Jun 2026')
    expect(periodName({ from: '2026-04-01', to: '2026-04-29' })).toBe('1 Apr 2026 to 29 Apr 2026')
  })
})

describe('weeksOf', () => {
  it('starts on Monday and fills the last week', () => {
    const weeks = weeksOf({ from: '2026-12-01', to: '2026-12-31' })
    expect(weeks).toHaveLength(5)
    expect(weeks[0]).toEqual([null, '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06'])
    expect(weeks[4]).toEqual(['2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31', null, null, null])
  })
})
