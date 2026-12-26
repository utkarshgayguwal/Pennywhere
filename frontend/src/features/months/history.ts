import { formatRupees } from '../../lib/money'
import type { HistoryEntry } from './data'

/** What happened, in one sentence. */
export function describe({ action, changes }: HistoryEntry): string {
  const entry = `${changes.description}, ${formatRupees(changes.amount ?? '0.00')}`

  switch (action) {
    case 'month_closed':
      return 'You closed the month.'
    case 'month_reopened':
      return `You reopened the month: ${changes.reason}`
    case 'category_changed':
      return `Moved from ${changes.from} to ${changes.to}.`
    case 'payment_split':
      return `Split between ${changes.to}. It was in ${changes.from}.`
    case 'categories_merged':
      return `The category ${changes.from} was merged into ${changes.to}.`
    case 'statement_added':
      return `A statement of ${changes.account} was added.`
    case 'opening_balance_changed':
      return `The opening balance of ${changes.account} became ${formatRupees(changes.balance ?? '0.00')}.`
    case 'entry_added':
      return `You added an entry: ${entry}.`
    case 'entry_changed':
      return `You changed an entry. It is now: ${entry}.`
    case 'entry_removed':
      return `You deleted an entry: ${entry}.`
    case 'entry_matched':
      return `Your entry and a row of the bank became one payment: ${entry}.`
    case 'entry_unmatched':
      return `Your entry and a row of the bank became two payments: ${entry}.`
  }
}
