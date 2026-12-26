import { describe, expect, it } from 'vitest'
import { tellStory } from './story'

const nothing = { spent: '0.00', earned: '0.00', kept: '0.00', comparison: null, largest_payment: null }

describe('tellStory', () => {
  it('explains what changed', () => {
    expect(
      tellStory({
        spent: '700.00',
        earned: '20000.00',
        kept: '19300.00',
        comparison: {
          from: '2026-05-01',
          to: '2026-05-15',
          change: '-400.00',
          grew: { id: 1, name: 'Food', amount: '700.00', change: '500.00' },
          fell: { id: 2, name: 'Travel', amount: '0.00', change: '900.00' },
        },
        largest_payment: { name: 'Cafe', date: '2026-06-10', amount: '700.00' },
      }),
    ).toEqual([
      'You spent ₹700.00, ₹400.00 less than 1 May 2026 to 15 May 2026.',
      'Food grew the most, by ₹500.00 to ₹700.00.',
      'Travel fell the most, by ₹900.00 to ₹0.00.',
      'Your largest payment was ₹700.00 to Cafe on 10 Jun 2026.',
      'You earned ₹20,000.00 and did not spend ₹19,300.00 of it.',
    ])
  })

  it('is short when there is little to say', () => {
    expect(tellStory(nothing)).toEqual(['No money came in or was spent in this period.'])
    expect(tellStory({ ...nothing, spent: '10.00', kept: '-10.00' })).toEqual(['You spent ₹10.00.', 'No income arrived in this period.'])
    expect(tellStory({ ...nothing, spent: '30.00', earned: '10.00', kept: '-20.00' })[1]).toBe('You earned ₹10.00, which is ₹20.00 less than you spent.')
  })
})
