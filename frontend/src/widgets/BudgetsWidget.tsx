import { Link } from 'react-router'
import { BudgetBar } from '../features/budgets/BudgetBar'
import type { Budget, Use } from '../features/budgets/data'
import { useWidget } from '../features/dashboard/data'
import { monthName, type Period } from '../lib/period'
import { Block } from './Block'

type Data = { month: string; count: number; items: Budget[]; total: Use | null }

export function BudgetsWidget({ title, period }: { title: string; period: Period }) {
  const budgets = useWidget<Data>('budgets', period)

  return (
    <Block title={title} query={budgets}>
      {({ month, count, items }) => (
        <>
          {count === 0 ? (
            <p className="mt-2">You have no budgets in {monthName(month)}.</p>
          ) : (
            <>
              <p className="mt-1 text-sm text-muted">
                {monthName(month)}
                {count > items.length && `, the ${items.length} closest to their limit`}
              </p>
              <ul className="mt-3 space-y-4">
                {items.map((item) => (
                  <li key={item.category.id}>
                    <p className="mb-1 break-words">
                      {item.category.name.replace(' > ', ' › ')}
                      {item.period === 'year' && <span className="text-sm text-muted">, for the year</span>}
                    </p>
                    <BudgetBar use={item} />
                  </li>
                ))}
              </ul>
            </>
          )}
          <Link to={`/budgets?month=${month}`} className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            {count === 0 ? 'Set a budget' : 'See all budgets'}
          </Link>
        </>
      )}
    </Block>
  )
}
