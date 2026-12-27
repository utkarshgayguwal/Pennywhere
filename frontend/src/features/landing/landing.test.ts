import { describe, expect, it } from 'vitest'
import { scenes } from './content'
import { durationText, payBack } from './loan'
import { atBank, everyMonth, forecast, gapAt, goal, left, loan, loanWith, month, mostExtra, payments as rows, piece, printed, rupees, shares, spent } from './sample'
import { atFirst, count, shapes, type ShapeName } from './stage/shapes'
import { checkRows } from './statement'

const sum = (rows: { amount: number }[]) => rows.reduce((total, row) => total + row.amount, 0)

describe('the balance check', () => {
  const payments = [
    { id: 'one', name: 'One', amount: -100n },
    { id: 'two', name: 'Two', amount: -50n },
    { id: 'three', name: 'Three', amount: 20n },
  ]

  it('fits when no payment is taken out', () => {
    expect(checkRows(1000n, payments, null).every((row) => row.missing === 0n)).toBe(true)
  })

  it('finds the payment that is taken out on the page, right after its place, and nothing else', () => {
    expect(gapAt(atFirst.gap)).toMatchObject({ id: 'fuel', printed: 9150n, missing: -100n })
    for (const place of [1, 2, 3]) {
      const wrong = checkRows(10000n, rows, rows[place].id).filter((row) => row.missing !== 0n)
      expect(wrong).toMatchObject([{ id: rows[place + 1].id, missing: rows[place].amount, printed: printed[place + 1] }])
    }
  })
})

describe('the loan example', () => {
  it('gives the same numbers as the app and its guide', () => {
    const extra = payBack({ owed: 19_00_000_00n, rate: 850n, monthly: 30_000_00n })!
    expect(loan.interest - extra.interest).toBe(3_31_649_61n)
    expect(durationText(loan.months - extra.months)).toBe('2 years 10 months')
  })

  it('has one bar for each year that has begun', () => {
    for (const extra of [0, 5000, mostExtra]) {
      const { years, months } = loanWith(extra)
      expect(years).toHaveLength(Math.ceil(months / 12))
    }
  })

  it('knows a payment that never ends the loan', () => {
    expect(payBack({ owed: 20_00_000_00n, rate: 850n, monthly: 14_000_00n })).toBeNull()
  })
})

describe('the made-up month', () => {
  it('adds up everywhere it is shown', () => {
    expect(spent).toBe(38000)
    expect(left).toBe(14000)
    expect(atBank).toBe(forecast.balances[1])
    expect(sum(everyMonth)).toBe(29299)
  })

  it('puts every rupee earned into whole pieces', () => {
    expect(sum(shares)).toBe(month.earned)
    expect([...shares.map((share) => share.amount), atBank, goal.saved, goal.target].every((amount) => amount % piece === 0)).toBe(true)
  })

  it('writes rupees the Indian way', () => {
    expect(rupees(2000000)).toBe('₹20,00,000')
  })
})

describe('the shapes on the stage', () => {
  const names = Object.keys(shapes) as ShapeName[]

  it('each have a scene, and no scene shares its place on the page with another', () => {
    expect(scenes.map((scene) => scene.shape).sort()).toEqual([...names].sort())
    expect(new Set(scenes.map((scene) => scene.id)).size).toBe(scenes.length)
  })

  it.each(names)('%s keeps all its pieces inside its square at any moment', (name) => {
    const touches = [atFirst, { gap: 2.4, extra: 0, point: { x: 0.6, y: 0.1 } }, { gap: 3, extra: mostExtra, point: { x: -0.2, y: -0.6 } }]
    for (const [index, time] of [0, 0.4, 3.3, 7.9, 61.7].entries()) {
      const { pieces } = shapes[name](time, touches[index % 3])
      expect(pieces).toHaveLength(count)
      for (const one of pieces) {
        const values = [one.x, one.y, one.width, one.height, one.turn, one.solid]
        expect(values.every(Number.isFinite)).toBe(true)
        expect(Math.max(Math.abs(one.x), Math.abs(one.y))).toBeLessThanOrEqual(1)
      }
    }
  })

  it('names the slice of the pie under the pointer', () => {
    const at = (x: number, y: number) => shapes.pie(0, { ...atFirst, point: { x, y } }).labels!.map((label) => label.text)
    expect(at(0.6, 0)).toEqual(['47%', 'Home, ₹18,000'])
    expect(at(-0.04, -0.6)[1]).toBe('Entertainment, ₹1,000')
    expect(at(0, 0)[1]).toBe('Nov 2026')
  })
})
