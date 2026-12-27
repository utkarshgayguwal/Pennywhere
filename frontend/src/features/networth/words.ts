import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'

export function changeText({ since, amount }: { since: string; amount: string }): string {
  if (amount === '0.00') return `The same as on ${formatDate(since)}.`
  return `${formatRupees(amount.replace('-', ''))} ${amount.startsWith('-') ? 'less' : 'more'} than on ${formatDate(since)}.`
}
