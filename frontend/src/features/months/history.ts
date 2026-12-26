import { formatRupees } from '../../lib/money'
import type { HistoryEntry } from './data'

/** What happened, in one sentence. */
export function describe({ action, changes }: HistoryEntry): string {
  switch (action) {
    case 'month_closed':
      return 'You closed the month.'
    case 'month_reopened':
      return `You reopened the month: ${changes.reason}`
    case 'category_changed':
      return `Moved from ${changes.from} to ${changes.to}.`
    case 'categories_merged':
      return `The category ${changes.from} was merged into ${changes.to}.`
    case 'statement_added':
      return `A statement of ${changes.account} was added.`
    case 'opening_balance_changed':
      return `The opening balance of ${changes.account} became ${formatRupees(changes.balance ?? '0.00')}.`
  }
}
