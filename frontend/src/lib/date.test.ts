import { formatDate } from './date'

test('shows the day first', () => {
  expect(formatDate('2026-04-01')).toBe('01/04/2026')
})
