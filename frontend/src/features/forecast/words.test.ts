import { expect, it } from 'vitest'
import { monthChoices, plannedText, resultText } from './words'

it('says where it leads', () => {
  const months = [
    { month: '2026-12', end: '100.00' },
    { month: '2027-01', end: '150000.50' },
  ]
  expect(resultText(months, null)).toBe('At this pace you would have about ₹1,50,000.50 at the end of Jan 2027.')
  expect(resultText(months, '2027-01')).toBe('At this pace your bank accounts would run out in Jan 2027.')
})

it('shows which way a plan goes', () => {
  expect(plannedText({ name: 'Bonus', direction: 'in', amount: '9000.00' })).toBe('+ ₹9,000.00 Bonus')
  expect(plannedText({ name: 'Laptop', direction: 'out', amount: '50000.00' })).toBe('− ₹50,000.00 Laptop')
})

it('offers the coming months, over the end of a year', () => {
  expect(monthChoices('2026-11', 4)).toEqual(['2026-11', '2026-12', '2027-01', '2027-02'])
  expect(monthChoices('2026-11', 2, '2026-05')).toEqual(['2026-05', '2026-11', '2026-12'])
  expect(monthChoices('2026-11', 2, '2026-12')).toEqual(['2026-11', '2026-12'])
})
