import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import type { Goal } from '../features/goals/data'
import { GoalBar, GoalStatus } from '../features/goals/GoalBar'
import { formatDate } from '../lib/date'
import { formatRupees } from '../lib/money'
import type { Period } from '../lib/period'
import { Block } from './Block'

type Data = { count: number; items: Goal[] }

export function GoalsWidget({ title, period }: { title: string; period: Period }) {
  const goals = useWidget<Data>('goals', period)

  return (
    <Block title={title} query={goals}>
      {({ count, items }) => (
        <>
          {count === 0 ? (
            <p className="mt-2">You are not saving for anything yet.</p>
          ) : (
            <>
              <p className="mt-1 text-sm text-muted">
                As of today, whatever period you chose
                {count > items.length && `. ${items.length} of ${count} goals`}
              </p>
              <ul className="mt-3 space-y-4">
                {items.map((goal) => (
                  <li key={goal.id}>
                    <p className="mb-1 break-words">
                      {goal.name}
                      <GoalStatus goal={goal} />
                    </p>
                    <GoalBar goal={goal} />
                    {goal.needed_per_month && goal.target_date && (
                      <p className="mt-1 text-sm">
                        Save {formatRupees(goal.needed_per_month)} a month until {formatDate(goal.target_date)}.
                      </p>
                    )}
                  </li>
                ))}
              </ul>
            </>
          )}
          <Link to="/goals" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            {count === 0 ? 'Add a goal' : 'See all goals'}
          </Link>
        </>
      )}
    </Block>
  )
}
