export type DateRange = 'month' | 'quarter' | 'half_year' | 'year'
export type Period = { from: string; to: string }

const months: Record<DateRange, number> = { month: 1, quarter: 3, half_year: 6, year: 12 }
const names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

const pad = (number: number) => String(number).padStart(2, '0')

/** Months counted from year 0, so that adding and taking away is plain arithmetic. */
function monthNumber(date: string): number {
  const [year, month] = date.split('-').map(Number)
  return year * 12 + month - 1
}

function wholeMonths(first: number, count: number): Period {
  const last = first + count - 1
  const lastDay = new Date(Date.UTC(Math.floor(last / 12), (last % 12) + 1, 0)).getUTCDate()
  const text = (number: number) => `${Math.floor(number / 12)}-${pad((number % 12) + 1)}`
  return { from: `${text(first)}-01`, to: `${text(last)}-${pad(lastDay)}` }
}

export function today(): string {
  const now = new Date()
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
}

/** The period a date is in. Quarters and years follow the calendar. "6 months" ends with the month of the date. */
export function periodAround(range: DateRange, date: string): Period {
  const month = monthNumber(date)
  const first = range === 'half_year' ? month - 5 : month - (month % months[range])
  return wholeMonths(first, months[range])
}

/** The same kind of period, some steps earlier or later. */
export function shiftPeriod(range: DateRange, period: Period, steps: number): Period {
  return wholeMonths(monthNumber(period.from) + steps * months[range], months[range])
}

/** "2026-04" becomes "Apr 2026". */
export function monthName(month: string): string {
  const [year, number] = month.split('-')
  return `${names[Number(number) - 1]} ${year}`
}

/** "2026-04-01" becomes "1 Apr 2026". */
export function dayName(date: string): string {
  return `${Number(date.slice(8))} ${monthName(date.slice(0, 7))}`
}

export function periodName({ from, to }: Period): string {
  const [first, last] = [from.slice(0, 7), to.slice(0, 7)]
  const isWhole = wholeMonths(monthNumber(from), monthNumber(to) - monthNumber(from) + 1)
  if (isWhole.from !== from || isWhole.to !== to) return `${dayName(from)} to ${dayName(to)}`
  return first === last ? monthName(first) : `${monthName(first)} to ${monthName(last)}`
}

/** The days of a month in rows of Monday to Sunday. A place before the first or after the last day is null. */
export function weeksOf(month: Period): (string | null)[][] {
  const emptyBefore = (new Date(`${month.from}T00:00:00Z`).getUTCDay() + 6) % 7
  const days = Array.from({ length: Number(month.to.slice(8)) }, (_, index) => `${month.from.slice(0, 8)}${pad(index + 1)}`)
  const places = [...Array<null>(emptyBefore).fill(null), ...days]
  while (places.length % 7 > 0) places.push(null)
  return Array.from({ length: places.length / 7 }, (_, week) => places.slice(week * 7, week * 7 + 7))
}
