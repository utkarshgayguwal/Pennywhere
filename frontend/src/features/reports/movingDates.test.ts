import { expect, test } from 'vitest'
import { addressOf } from './data'
import { datesOf, withDates, withoutDates } from './movingDates'

test('the dates move along', () => {
  expect(datesOf('month', '2027-01-05')).toEqual({ from: '2027-01-01', to: '2027-01-31' })
  expect(datesOf('last_month', '2027-01-05')).toEqual({ from: '2026-12-01', to: '2026-12-31' })
  expect(datesOf('half_year', '2027-01-05')).toEqual({ from: '2026-08-01', to: '2027-01-31' })
})

test('they take the place of the typed dates', () => {
  const saved = withoutDates({ search: 'food', from: '2026-12-03', to: '2026-12-09' }, 'last_month')
  expect(saved).toEqual({ search: 'food', range: 'last_month' })
  expect(withDates(saved, '2027-02-10')).toEqual({ search: 'food', from: '2027-01-01', to: '2027-01-31' })
})

test('fixed dates stay, and reports keep their own range', () => {
  expect(addressOf({ screen: 'transactions', filters: { from: '2026-12-03' } })).toBe('/transactions?from=2026-12-03')
  expect(addressOf({ screen: 'transactions', filters: { range: 'last_month' } }, '2027-01-05')).toBe('/transactions?from=2026-12-01&to=2026-12-31')
  expect(addressOf({ screen: 'money_flow', filters: { range: 'month' } })).toBe('/reports/money-flow?range=month')
})
