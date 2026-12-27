import { describe, expect, it } from 'vitest'
import type { AlertContent } from './data'
import { alertText } from './words'

describe('alertText', () => {
  const budget = { name: 'Food > Eating out', month: '2026-06', used_percent: 85, limit: '1000.00' }

  it.each<[AlertContent, string]>([
    [{ type: 'low_balance', facts: { month: '2026-08', amount: '-500.00' } }, 'Your bank accounts would run out in Aug 2026, and be ₹500.00 short.'],
    [{ type: 'low_balance', facts: { month: '2026-08', amount: '500.00' } }, 'Your bank accounts would hold only ₹500.00 at the end of Aug 2026.'],
    [{ type: 'payment_due', facts: { name: 'Films', date: '2026-06-15', amount: '200.00' } }, 'Films is due today, about ₹200.00.'],
    [{ type: 'payment_due', facts: { name: 'Films', date: '2026-06-17', amount: '200.00' } }, 'Films is due on 17/06/2026, about ₹200.00.'],
    [{ type: 'budget', facts: { ...budget, period: 'month', over: null } }, 'You have used 85% of your Food › Eating out budget of ₹1,000.00 for Jun 2026.'],
    [{ type: 'budget', facts: { ...budget, period: 'year', over: '50.00' } }, 'You are ₹50.00 over your Food › Eating out budget of ₹1,000.00 for 2026.'],
    [{ type: 'large_payment', facts: { name: null, date: '2026-06-10', amount: '15000.00' } }, 'A large payment of ₹15,000.00 on 10/06/2026. Was it yours?'],
    [{ type: 'goal_behind', facts: { name: 'Trip', date: '2026-06-01', left: '500.00', needed_per_month: null } }, 'The date for Trip has passed, and ₹500.00 is still missing.'],
  ])('%o', (alert, text) => expect(alertText(alert, '2026-06-15').text).toBe(text))
})
