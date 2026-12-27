import { formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import type { ForecastMonth, Problem } from './data'

export const problems: Record<Problem, string> = {
  no_records: 'There is nothing to look ahead from yet. Import a bank statement first.',
  old_records: 'Your statements end too long ago for a forecast. Import newer ones first.',
  too_short: 'A forecast needs at least one full month of statements, to see what is usual for you.',
}

/** The answer in one sentence. */
export function resultText(months: { month: string; end: string }[], runsOut: string | null): string {
  if (runsOut) return `At this pace your bank accounts would run out in ${monthName(runsOut)}.`
  const last = months[months.length - 1]
  return `At this pace you would have about ${formatRupees(last.end)} at the end of ${monthName(last.month)}.`
}

/** "+ ₹9,000.00 Bonus". */
export const plannedText = ({ name, direction, amount }: ForecastMonth['planned'][number]) => `${direction === 'in' ? '+' : '−'} ${formatRupees(amount)} ${name}`

/** The coming months to choose from, such as "2026-12", and an older one that is chosen already. */
export function monthChoices(first: string, count: number, chosen?: string): string[] {
  const [year, month] = first.split('-').map(Number)
  const months = Array.from({ length: count }, (_, index) => {
    const number = month - 1 + index
    return `${year + Math.floor(number / 12)}-${String((number % 12) + 1).padStart(2, '0')}`
  })
  return chosen && !months.includes(chosen) ? [chosen, ...months].sort() : months
}
