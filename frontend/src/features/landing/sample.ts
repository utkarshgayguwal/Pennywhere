import { formatRupees } from '../../lib/money'

/** Everything on the landing page is about one made-up person. landing.test.ts checks that the figures add up. */
export const rupees = (amount: bigint | number) => formatRupees(`${amount}.00`).replace(/\.00$/, '')

export type Part = { id: string; name: string; colour: string }

export const parts = {
  earned: { id: 'earned', name: 'Earned', colour: 'var(--chart-earned)' },
  home: { id: 'home', name: 'Home', colour: '#4f74d9' },
  food: { id: 'food', name: 'Food', colour: '#d9772f' },
  shopping: { id: 'shopping', name: 'Shopping', colour: '#b7860b' },
  transport: { id: 'transport', name: 'Transport', colour: '#1f9d8a' },
  phone: { id: 'phone', name: 'Phone and internet', colour: '#3a93bd' },
  fun: { id: 'fun', name: 'Entertainment', colour: '#c4477f' },
  invested: { id: 'invested', name: 'Invested', colour: 'var(--accent)' },
} satisfies Record<string, Part>

/** How five payments look on a bank statement, and what Pennywhere makes of them. */
export const readRows: { raw: string; name: string; category: string; part: Part; amount: number }[] = [
  { raw: 'NEFT CR 000418 ASTER STUDIO PAYROLL', name: 'Aster Studio', category: 'Salary', part: parts.earned, amount: 62000 },
  { raw: 'UPI/DR/441702/R MENON/RENT NOV', name: 'R Menon', category: 'Rent', part: parts.home, amount: -18000 },
  { raw: 'UPI/DR/441955/KIRANA CORNER/PAY', name: 'Kirana Corner', category: 'Groceries', part: parts.food, amount: -1240 },
  { raw: 'ACH DR NORTHSTAR FUND SIP 7731', name: 'Northstar Fund', category: 'Mutual funds', part: parts.invested, amount: -10000 },
  { raw: 'UPI/DR/442208/CITY METRO/TOPUP', name: 'City Metro', category: 'Transport', part: parts.transport, amount: -150 },
]

export const month = {
  name: 'Nov 2026',
  opening: 10000,
  earned: 62000,
  invested: 10000,
  stillDue: 2000,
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
export const freeToSpend = month.earned - spent - month.invested - month.stillDue

export const everyMonth = [
  { name: 'Rent', amount: 18000 },
  { name: 'Northstar Fund SIP', amount: 10000 },
  { name: 'Broadband', amount: 700 },
  { name: 'Mobile recharge', amount: 300 },
  { name: 'Music', amount: 299 },
]

export const budgets = [
  { name: 'Food', spent: 9000, limit: 10000 },
  { name: 'Shopping', spent: 5000, limit: 8000 },
  { name: 'Transport', spent: 4000, limit: 3500 },
]

const [home, food, shopping, ...rest] = month.spending

/** The whole month in coins of ₹1,000, lowest pile first. Every rupee earned lies in one of them. */
export const coin = 1000
export const piles = [
  { name: 'Shopping', amount: shopping.amount },
  { name: 'Other', amount: rest.reduce((sum, { amount }) => sum + amount, 0) },
  { name: 'Food', amount: food.amount },
  { name: 'Invested', amount: month.invested },
  { name: 'Left', amount: month.earned - spent - month.invested, isLeft: true },
  { name: 'Home', amount: home.amount },
]

/** Bank balance at the end of the month, then the forecast. */
export const forecast = { known: [10000, 24000], coming: [24000, 37000, 49000, 62000], months: ['Oct', 'Nov', 'Dec', 'Jan', 'Feb'] }

/** What an accountant sees of the same month. */
export const books = {
  debit: [
    { name: 'Bank account', amount: month.opening + month.earned - spent - month.invested },
    { name: 'Mutual funds', amount: month.invested },
    { name: 'All spending', amount: spent },
  ],
  credit: [
    { name: 'Salary', amount: month.earned },
    { name: 'Opening balance', amount: month.opening },
  ],
}
