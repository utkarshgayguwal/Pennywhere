import { formatRupees } from '../../lib/money'
import { payBack } from './loan'
import { checkRows, type Payment } from './statement'

/** Everything on the landing page is about one made-up person. landing.test.ts checks that the figures add up. */
export const rupees = (amount: bigint | number) => formatRupees(`${amount}.00`).replace(/\.00$/, '')

export type Part = { id: string; name: string; colour: string }

export const parts = {
  home: { id: 'home', name: 'Home', colour: '#4f74d9' },
  food: { id: 'food', name: 'Food', colour: '#d9772f' },
  shopping: { id: 'shopping', name: 'Shopping', colour: '#b7860b' },
  transport: { id: 'transport', name: 'Transport', colour: '#1f9d8a' },
  phone: { id: 'phone', name: 'Phone and internet', colour: '#3a93bd' },
  fun: { id: 'fun', name: 'Entertainment', colour: '#c4477f' },
  invested: { id: 'invested', name: 'Invested', colour: '#8a6bd1' },
  left: { id: 'left', name: 'Left', colour: 'var(--accent)' },
} satisfies Record<string, Part>

export const month = {
  name: 'Nov 2026',
  earned: 62000,
  invested: 10000,
  spending: [
    { part: parts.home, amount: 18000 },
    { part: parts.food, amount: 9000 },
    { part: parts.shopping, amount: 5000 },
    { part: parts.transport, amount: 4000 },
    { part: parts.phone, amount: 1000 },
    { part: parts.fun, amount: 1000 },
  ],
}

export const spent = month.spending.reduce((sum, { amount }) => sum + amount, 0)

export const everyMonth = [
  { name: 'Rent', day: 1, part: parts.home, amount: 18000 },
  { name: 'Northstar Fund SIP', day: 5, part: parts.invested, amount: 10000 },
  { name: 'Broadband', day: 12, part: parts.phone, amount: 700 },
  { name: 'Mobile recharge', day: 18, part: parts.phone, amount: 300 },
  { name: 'Music', day: 24, part: parts.fun, amount: 299 },
]

/** The whole month in pieces of ₹1,000: every rupee earned was spent, invested or is left. The page is drawn with them. */
export const piece = 1000
export const left = month.earned - spent - month.invested
export const shares: { part: Part; amount: number }[] = [...month.spending, { part: parts.invested, amount: month.invested }, { part: parts.left, amount: left }]

export const goal = { name: 'Trip to Goa', saved: 45000, target: 60000 }

/** Bank balance at the end of each month. The first two are known, the others expected. */
export const forecast = { known: 2, balances: [10000, 24000, 18000, 36000, 30000, 46000], months: ['Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'] }

/** What both the records and the bank say at the end of the month. */
export const atBank = forecast.balances[0] + left

const owed = 20_00_000_00n
const usual = 25_000_00n

/** The loan of the page: ₹20,00,000 at 8.5% with ₹25,000 a month, and what `extra` whole rupees more each month change. */
export const loanWith = (extra: number) => payBack({ owed, rate: 850n, monthly: usual + BigInt(Math.round(extra)) * 100n })!
export const loan = loanWith(0)
export const mostExtra = 25000

/** Five rows of a statement. The first and the last can't be proven by the balances around them, so only the others go missing. */
const start = 10000n
export const payments: Payment[] = [
  { id: 'cafe', name: 'Café', amount: -250n },
  { id: 'recharge', name: 'Recharge', amount: -100n },
  { id: 'fuel', name: 'Fuel', amount: -500n },
  { id: 'groceries', name: 'Groceries', amount: -1240n },
  { id: 'refund', name: 'Refund', amount: 300n },
]
export const printed = checkRows(start, payments, null).map((row) => row.printed)

/** What the check finds when the payment in this place is taken out: the row after the gap, and how much is missing. */
export const gapAt = (place: number) => checkRows(start, payments, payments[place].id).find((row) => row.missing !== 0n)!
