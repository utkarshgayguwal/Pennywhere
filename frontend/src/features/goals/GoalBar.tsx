import { formatRupees } from '../../lib/money'
import type { Goal } from './data'
import { statusNames } from './pace'

export function GoalStatus({ goal }: { goal: Goal }) {
  const name = statusNames[goal.status]
  if (!name) return null
  return <span className={`ml-3 text-sm font-medium ${goal.status === 'behind' || goal.status === 'late' ? 'text-danger' : 'text-accent'}`}>{name}</span>
}

/** How much of a goal is there. The words say the same as the bar. */
export function GoalBar({ goal }: { goal: Goal }) {
  return (
    <>
      <div className="h-2 overflow-hidden rounded-full bg-line" aria-hidden>
        <div className="h-full rounded-full bg-accent" style={{ width: `${goal.saved_percent}%` }} />
      </div>
      <p className="mt-1 flex justify-between gap-4 text-sm tabular-nums">
        <span className="text-muted">
          {formatRupees(goal.saved)} of {formatRupees(goal.target_amount)} ({goal.saved_percent}%)
        </span>
        {goal.left !== '0.00' && <span>{formatRupees(goal.left)} left</span>}
      </p>
    </>
  )
}
