import { formatRupees } from '../lib/money'
import { dayName } from '../lib/period'

type Change = { id: number; name: string; amount: string; change: string }

export type Story = {
  spent: string
  earned: string
  kept: string
  comparison: { from: string; to: string; change: string; grew: Change | null; fell: Change | null } | null
  largest_payment: { name: string; date: string; amount: string } | null
}

const isZero = (amount: string) => /^-?0\.00$/.test(amount)

/** Turns the facts about a period into plain sentences. */
export function tellStory({ spent, earned, kept, comparison, largest_payment }: Story): string[] {
  if (isZero(spent) && isZero(earned)) return ['No money came in or was spent in this period.']

  const sentences = [`You spent ${formatRupees(spent)}${comparison ? `, ${compared(comparison.change)} ${dayName(comparison.from)} to ${dayName(comparison.to)}` : ''}.`]

  if (comparison?.grew) sentences.push(`${comparison.grew.name} grew the most, by ${formatRupees(comparison.grew.change)} to ${formatRupees(comparison.grew.amount)}.`)
  if (comparison?.fell) sentences.push(`${comparison.fell.name} fell the most, by ${formatRupees(comparison.fell.change)} to ${formatRupees(comparison.fell.amount)}.`)
  if (largest_payment) sentences.push(`Your largest payment was ${formatRupees(largest_payment.amount)} to ${largest_payment.name} on ${dayName(largest_payment.date)}.`)

  if (isZero(earned)) sentences.push('No income arrived in this period.')
  else if (kept.startsWith('-')) sentences.push(`You earned ${formatRupees(earned)}, which is ${formatRupees(kept.slice(1))} less than you spent.`)
  else sentences.push(`You earned ${formatRupees(earned)} and did not spend ${formatRupees(kept)} of it.`)

  return sentences
}

function compared(change: string): string {
  if (isZero(change)) return 'the same as'
  return change.startsWith('-') ? `${formatRupees(change.slice(1))} less than` : `${formatRupees(change)} more than`
}
