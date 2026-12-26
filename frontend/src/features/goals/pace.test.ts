import { describe, expect, it } from 'vitest'
import type { Goal } from './data'
import { paceText } from './pace'

const goal = (changes: Partial<Goal>): Goal => ({
  id: 1,
  name: 'Laptop',
  account_id: 1,
  counts_all: true,
  target_amount: '60000.00',
  target_date: '2027-06-30',
  saved: '20000.00',
  left: '40000.00',
  saved_percent: 33,
  status: 'behind',
  needed_per_month: '6666.67',
  usual_per_month: '4000.00',
  expected_month: '2027-10',
  savings: [],
  ...changes,
})

describe('paceText', () => {
  it.each([
    [{}, 'Save ₹6,666.67 a month to get there in time. Lately you added ₹4,000.00 a month. At that pace you get there in Oct 2027.'],
    [{ usual_per_month: '-500.00', expected_month: null }, 'Save ₹6,666.67 a month to get there in time. Lately it went down by ₹500.00 a month.'],
    [{ usual_per_month: '0.00', expected_month: null, needed_per_month: null }, 'Lately nothing was added.'],
    [{ usual_per_month: null, expected_month: null, needed_per_month: null }, 'Your usual saving shows once there is a month to look back on.'],
    [{ status: 'reached' as const }, 'You have the full amount.'],
  ])('%o', (changes, text) => expect(paceText(goal(changes))).toBe(text))
})
