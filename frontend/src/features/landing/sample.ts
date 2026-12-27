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

/** The rows that sort themselves at the top of the page. */
export const heroRows: { raw: string; name: string; part: Part; amount: number }[] = [
  { raw: 'NEFT CR 000418 ASTER STUDIO PAYROLL', name: 'Aster Studio', part: parts.earned, amount: 62000 },
  { raw: 'UPI/DR/441702/R MENON/RENT NOV', name: 'R Menon', part: parts.home, amount: -18000 },
  { raw: 'UPI/DR/441955/KIRANA CORNER/PAY', name: 'Kirana Corner', part: parts.food, amount: -1240 },
  { raw: 'ACH DR NORTHSTAR FUND SIP 7731', name: 'Northstar Fund', part: parts.invested, amount: -10000 },
  { raw: 'UPI/DR/442208/CITY METRO/TOPUP', name: 'City Metro', part: parts.transport, amount: -150 },
  { raw: 'UPI/DR/442319/BLUE CUP CAFE/PAY', name: 'Blue Cup Cafe', part: parts.food, amount: -250 },
]

export const month = {
  name: 'Nov 2026',
  opening: 10000,
  earned: 62000,
  invested: 10000,
  stillDue: 2000,
  spending: [
    { part: parts.home, amount: 18000 },
    { part: parts.food, amount: 9450 },
    { part: parts.shopping, amount: 5200 },
    { part: parts.transport, amount: 3150 },
    { part: parts.phone, amount: 1199 },
    { part: parts.fun, amount: 1001 },
  ],
}

export const spent = month.spending.reduce((sum, { amount }) => sum + amount, 0)
export const freeToSpend = month.earned - spent - month.invested - month.stillDue

export const everyMonth = [
  { name: 'Rent', amount: 18000 },
  { name: 'Northstar Fund SIP', amount: 10000 },
  { name: 'Broadband', amount: 799 },
  { name: 'Mobile recharge', amount: 400 },
  { name: 'Music', amount: 299 },
]

export const budgets = [
  { name: 'Food', spent: 9450, limit: 10000 },
  { name: 'Shopping', spent: 5200, limit: 8000 },
  { name: 'Transport', spent: 3150, limit: 3000 },
]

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
