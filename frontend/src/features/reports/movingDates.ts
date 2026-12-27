import { periodAround, shiftPeriod, type DateRange, type Period } from '../../lib/period'

/** Dates of a saved transaction list that move along with the calendar. */
export const movingDates = {
  month: 'This month',
  last_month: 'Last month',
  quarter: 'This quarter',
  half_year: 'Last 6 months, with this one',
  year: 'This year',
} as const satisfies Record<DateRange | 'last_month', string>

export type MovingDates = keyof typeof movingDates

export const isMoving = (range: string | undefined): range is MovingDates => range !== undefined && Object.hasOwn(movingDates, range)

export function datesOf(range: MovingDates, today: string): Period {
  return range === 'last_month' ? shiftPeriod('month', periodAround('month', today), -1) : periodAround(range, today)
}

/** The filters of a saved list as the transactions screen knows them, with the dates of today. */
export function withDates({ range, ...filters }: Record<string, string>, today: string): Record<string, string> {
  return isMoving(range) ? { ...filters, ...datesOf(range, today) } : filters
}

/** The filters to save, with dates that move along in place of the typed ones. */
export function withoutDates(filters: Record<string, string>, range: MovingDates): Record<string, string> {
  return { ...Object.fromEntries(Object.entries(filters).filter(([name]) => name !== 'from' && name !== 'to')), range }
}
