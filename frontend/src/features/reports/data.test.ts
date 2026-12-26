import { addressOf, flowName, periodFilters } from './data'

const april = { from: '2026-04-01', to: '2026-04-30' }

test('a saved month opens with the current month, and custom dates stay', () => {
  expect(periodFilters('month', april)).toEqual({ range: 'month' })
  expect(periodFilters('custom', april)).toEqual({ range: 'custom', ...april })
})

test('a saved view leads to its screen with its filters', () => {
  expect(addressOf({ screen: 'transactions', filters: { search: 'tea & milk' } })).toBe('/transactions?search=tea+%26+milk')
  expect(addressOf({ screen: 'money_flow', filters: { range: 'year' } })).toBe('/reports/money-flow?range=year')
})

test('names a flow by what happened', () => {
  expect(flowName({ id: 1, name: 'Food', kind: 'spending', amount: '1.00' })).toBe('Food')
  expect(flowName({ id: 1, name: 'Food', kind: 'refund', amount: '1.00' })).toBe('Refunds: Food')
  expect(flowName({ id: null, name: null, kind: 'kept', amount: '1.00' })).toBe('Left over')
})
