import { formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import type { ExtraPlan } from './data'

const count = (number: number, word: string) => `${number} ${word}${number === 1 ? '' : 's'}`

/** 26 becomes "2 years 2 months". */
export function duration(months: number): string {
  const years = Math.floor(months / 12)
  const rest = months % 12
  return [years > 0 && count(years, 'year'), (rest > 0 || years === 0) && count(rest, 'month')].filter(Boolean).join(' ')
}

/** "8.500" becomes "8.5%". */
export const rateText = (rate: string) => `${rate.replace(/\.?0+$/, '')}%`

/** 1 becomes "1st". */
export function dayText(day: number): string {
  const ending = day >= 11 && day <= 13 ? 'th' : (['th', 'st', 'nd', 'rd'][day % 10] ?? 'th')
  return `${day}${ending}`
}

export function savingText(plan: ExtraPlan): string {
  if (plan.end === null) return `You would owe nothing any more, and save ${formatRupees(plan.interest_saved)} in interest.`
  if (plan.interest_saved === '0.00' && plan.months_saved === 0) return 'This changes nothing.'
  const sooner = plan.months_saved > 0 ? `You finish ${duration(plan.months_saved)} sooner, in ${monthName(plan.end)}` : `You still finish in ${monthName(plan.end)}`
  return `${sooner}, and pay ${formatRupees(plan.interest_saved)} less interest.`
}
