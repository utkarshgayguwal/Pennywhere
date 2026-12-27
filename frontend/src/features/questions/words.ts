import { formatRupees } from '../../lib/money'
import { periodName } from '../../lib/period'
import type { Line } from './data'

/** Sentences that show what can be asked. */
export const examples = ['Food spending last month', 'Top 5 shops this year', 'Compare travel this month and last month', 'Where did my money go last quarter?']

const isZero = (amount: string) => /^-?0+(\.0+)?$/.test(amount)

export function spanName({ from, to }: { from: string | null; to: string | null }): string {
  return from === null || to === null ? 'all records' : periodName({ from, to })
}

/** "Food, May 2026". */
export function lineName(line: Line): string {
  const span = spanName(line)
  return line.name === null ? span.charAt(0).toUpperCase() + span.slice(1) : `${line.name}, ${span}`
}

/** What moved the other way, when anything did. */
export function otherWay({ verb, money_in, money_out, is_net }: Line): string | null {
  const isIn = verb === 'earned' || verb === 'received'
  const other = isIn ? money_out : money_in
  if (isZero(other)) return null
  if (is_net) return isIn ? `${formatRupees(money_in)} came in and ${formatRupees(other)} went back.` : `${formatRupees(money_out)} went out and ${formatRupees(other)} came back.`
  return isIn ? `You also paid them ${formatRupees(other)}. It is not taken off.` : `They also paid you ${formatRupees(other)}. It is not taken off.`
}

export function differenceText(first: Line, second: Line, difference: string): string {
  if (isZero(difference)) return 'Both are the same.'
  const amount = formatRupees(difference.replace('-', ''))
  // Two periods of one thing are told apart by the period, two things in one period by the name.
  const [a, b] = first.name === second.name ? [spanName(first), spanName(second)] : [first.name ?? 'the first', second.name ?? 'the second']
  return difference.startsWith('-') ? `${amount} less for ${a} than for ${b}.` : `${amount} more for ${a} than for ${b}.`
}
