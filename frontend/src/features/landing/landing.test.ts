import { describe, expect, it } from 'vitest'
import { proof } from './content'
import { durationText, leastMonthly, payBack } from './loan'
import { books, everyMonth, coin, freeToSpend, month, piles, readRows, rupees, spent } from './sample'
import { checkRows } from './statement'

const sum = (rows: { amount: number }[]) => rows.reduce((total, row) => total + row.amount, 0)

describe('the balance check', () => {
  it('fits when no payment is taken out', () => {
    expect(checkRows(proof.start, proof.payments, null).every((row) => row.missing === 0n)).toBe(true)
  })

  it('finds the example of the page: ₹100 before the fuel', () => {
    const fuel = checkRows(proof.start, proof.payments, 'recharge').find((row) => row.id === 'fuel')
    expect(fuel).toMatchObject({ printed: 9150n, expected: 9250n, missing: -100n })
  })

  it('finds each payment that can be taken out, right after its place, and nothing else', () => {
    for (const id of proof.canTakeOut) {
      const place = proof.payments.findIndex((payment) => payment.id === id)
      const wrong = checkRows(proof.start, proof.payments, id).filter((row) => row.missing !== 0n)
      expect(wrong).toHaveLength(1)
      expect(wrong[0]).toMatchObject({ id: proof.payments[place + 1].id, missing: proof.payments[place].amount })
    }
  })
})

describe('the loan example', () => {
  const owed = 20_00_000_00n
  const now = payBack({ owed, rate: 850n, monthly: 25_000_00n })
  const extra = payBack({ owed: owed - 1_00_000_00n, rate: 850n, monthly: 30_000_00n })

  it('gives the same numbers as the app and its guide', () => {
    expect(now!.interest - extra!.interest).toBe(3_31_649_61n)
    expect(durationText(now!.months - extra!.months)).toBe('2 years 10 months')
  })

  it('knows a payment that never ends the loan, and the least one that does', () => {
    expect(payBack({ owed, rate: 850n, monthly: 14_000_00n })).toBeNull()
    expect(payBack({ owed, rate: 850n, monthly: leastMonthly(owed, 850n) })).not.toBeNull()
  })
})

describe('the made-up month', () => {
  it('adds up everywhere it is shown', () => {
    expect(spent).toBe(38000)
    expect(freeToSpend).toBe(12000)
    expect(sum(books.debit)).toBe(sum(books.credit))
    expect(sum(everyMonth)).toBe(29299)
    expect(month.earned).toBe(readRows[0].amount)
  })

  it('puts every rupee earned into a pile of whole coins', () => {
    expect(sum(piles)).toBe(month.earned)
    expect(piles.every((pile) => pile.amount % coin === 0)).toBe(true)
  })

  it('writes rupees the Indian way', () => {
    expect(rupees(2000000)).toBe('₹20,00,000')
  })
})
