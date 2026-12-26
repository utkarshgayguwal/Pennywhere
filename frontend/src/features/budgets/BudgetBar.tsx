import { formatRupees } from '../../lib/money'
import type { Use } from './data'

const isOver = (use: Use) => use.left.startsWith('-')

/** How much of a limit is used. The words say the same as the bar, so nothing depends on the colour. */
export function BudgetBar({ use }: { use: Use }) {
  return (
    <>
      <div className="h-2 overflow-hidden rounded-full bg-line" aria-hidden>
        <div className={`h-full rounded-full ${isOver(use) ? 'bg-danger' : 'bg-accent'}`} style={{ width: `${Math.min(use.used_percent, 100)}%` }} />
      </div>
      <p className="mt-1 flex justify-between gap-4 text-sm tabular-nums">
        <span className="text-muted">
          {formatRupees(use.spent)} of {formatRupees(use.limit)}
        </span>
        <span className={isOver(use) ? 'font-medium text-danger' : ''}>{isOver(use) ? `${formatRupees(use.left.slice(1))} over` : `${formatRupees(use.left)} left`}</span>
      </p>
    </>
  )
}
