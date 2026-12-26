import { describe, expect, it } from 'vitest'
import type { ExtraPlan } from './data'
import { dayText, duration, rateText, savingText } from './words'

it.each([
  [0, '0 months'],
  [1, '1 month'],
  [12, '1 year'],
  [26, '2 years 2 months'],
])('duration of %i', (months, text) => expect(duration(months)).toBe(text))

it.each([
  ['8.500', '8.5%'],
  ['10.000', '10%'],
  ['0.000', '0%'],
  ['8.875', '8.875%'],
])('rate %s', (rate, text) => expect(rateText(rate)).toBe(text))

it.each([
  [1, '1st'],
  [2, '2nd'],
  [11, '11th'],
  [23, '23rd'],
  [30, '30th'],
])('day %i', (day, text) => expect(dayText(day)).toBe(text))

describe('savingText', () => {
  const plan: ExtraPlan = { months: 10, end: '2027-04-05', interest: '900.00', paid: '10900.00', years: [], once: '0.00', months_saved: 14, interest_saved: '1500.00' }

  it.each([
    [{}, 'You finish 1 year 2 months sooner, in Apr 2027, and pay ₹1,500.00 less interest.'],
    [{ months_saved: 0 }, 'You still finish in Apr 2027, and pay ₹1,500.00 less interest.'],
    [{ months_saved: 0, interest_saved: '0.00' }, 'This changes nothing.'],
    [{ end: null, months: 0 }, 'You would owe nothing any more, and save ₹1,500.00 in interest.'],
  ])('%o', (changes, text) => expect(savingText({ ...plan, ...changes })).toBe(text))
})
