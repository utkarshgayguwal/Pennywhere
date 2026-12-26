import { useSearchParams } from 'react-router'
import { periodAround, shiftPeriod, today, type DateRange, type Period } from '../lib/period'

export type Range = DateRange | 'custom'

const isRange = (text: string | null): text is Range => ['month', 'quarter', 'half_year', 'year', 'custom'].includes(text ?? '')

/** The period a screen is about. The address holds it, so that coming back from another screen shows the same one. */
export function usePeriod(usualRange: DateRange) {
  const [params, setParams] = useSearchParams()
  const chosen = params.get('range')
  const range: Range = isRange(chosen) ? chosen : usualRange
  const periodIn = (address: URLSearchParams): Period => {
    const [from, to] = [address.get('from'), address.get('to')]
    return from && to ? { from, to } : periodAround(range === 'custom' ? 'month' : range, today())
  }
  // The address changes a moment before the screen does. Quick clicks must build on each other, so they start from the address.
  const latest = () => periodIn(new URLSearchParams(window.location.search))
  const show = (nextRange: Range, next: Period) => {
    // A screen can keep something else in its address, such as which kind of category it shows.
    const others = Object.fromEntries(new URLSearchParams(window.location.search))
    setParams({ ...others, range: nextRange, ...next })
  }

  function changeRange(next: Range) {
    const { to } = latest()
    if (next === 'custom') return show('custom', latest())
    // Stay near what is on screen, but never beyond today.
    show(next, periodAround(next, to < today() ? to : today()))
  }

  return {
    range,
    period: periodIn(params),
    show,
    changeRange,
    step: (steps: number) => range !== 'custom' && show(range, shiftPeriod(range, latest(), steps)),
  }
}
