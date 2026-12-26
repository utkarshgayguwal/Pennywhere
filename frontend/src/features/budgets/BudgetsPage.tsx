import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { PeriodSteps } from '../../components/PeriodBar'
import { formatRupees } from '../../lib/money'
import { monthName, periodAround, shiftPeriod, today, type Period } from '../../lib/period'
import { useCategoryChoices } from '../imports/choices'
import { BudgetBar } from './BudgetBar'
import { BudgetDialog } from './BudgetDialog'
import { useBudgets, type Budget, type Budgets } from './data'

export function BudgetsPage() {
  const [params, setParams] = useSearchParams()
  const thisMonth = today().slice(0, 7)
  const chosen = params.get('month') ?? ''
  const month = /^20\d{2}-(0[1-9]|1[0-2])$/.test(chosen) && chosen <= thisMonth ? chosen : thisMonth
  const period = periodAround('month', `${month}-01`)
  const budgets = useBudgets(month)
  const choices = useCategoryChoices()
  const [editing, setEditing] = useState<Budget | 'new' | null>(null)

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Budgets</h1>
          <p className="mt-1 max-w-prose text-muted">The most you want to spend in a category. Refunds are taken off, and moving your own money doesn’t count.</p>
        </div>
        <Button disabled={!budgets.data || !choices.data} onClick={() => setEditing('new')}>
          Add budget
        </Button>
      </header>
      <div className="mt-6 flex">
        <PeriodSteps period={period} onStep={(steps) => setParams({ month: shiftPeriod('month', period, steps).from.slice(0, 7) })} />
      </div>
      <div className="mt-6">
        <ErrorMessage error={budgets.error ?? choices.error} />
        {budgets.isPending && <p className="text-muted">Loading…</p>}
        {budgets.data && (
          <div className={budgets.isPlaceholderData ? 'opacity-60' : ''}>
            {budgets.data.items.length === 0 ? (
              <p>You have no budgets in {monthName(month)}. Start with one category that you want to spend less on.</p>
            ) : (
              <>
                <Summary budgets={budgets.data} />
                <ul className="mt-8 max-w-3xl">
                  {budgets.data.items.map((budget) => (
                    <Row key={budget.category.id} budget={budget} onEdit={() => setEditing(budget)} />
                  ))}
                </ul>
              </>
            )}
            <WithoutBudget budgets={budgets.data} period={period} />
          </div>
        )}
      </div>
      {editing && budgets.data && choices.data && (
        <BudgetDialog budget={editing === 'new' ? null : editing} month={month} budgets={budgets.data} choices={choices.data} onClose={() => setEditing(null)} />
      )}
    </>
  )
}

function Summary({ budgets: { total, per_day } }: { budgets: Budgets }) {
  if (!total) return null

  return (
    <section className="max-w-3xl rounded-lg border border-line bg-surface p-5">
      <h2 className="mb-3 font-medium">All monthly budgets together</h2>
      <BudgetBar use={total} />
      {per_day && <p className="mt-3 text-sm">That is {formatRupees(per_day)} a day until the end of the month.</p>}
    </section>
  )
}

function Row({ budget, onEdit }: { budget: Budget; onEdit: () => void }) {
  const { category, from, to } = budget

  return (
    <li className="border-b border-line py-4">
      <div className="mb-2 flex items-baseline justify-between gap-4">
        <span className="min-w-0 break-words">
          <Link to={`/transactions?${new URLSearchParams({ category_id: String(category.id), from, to })}`} className="font-medium hover:underline" title="See the transactions">
            {category.name.replace(' > ', ' › ')}
          </Link>
          {budget.period === 'year' && <span className="text-sm text-muted">, for the year {from.slice(0, 4)}</span>}
        </span>
        <Button look="quiet" aria-label={`Edit the budget of ${category.name}`} onClick={onEdit}>
          Edit
        </Button>
      </div>
      <BudgetBar use={budget} />
    </li>
  )
}

function WithoutBudget({ budgets, period }: { budgets: Budgets; period: Period }) {
  if (/^-|^0\.00$/.test(budgets.without_budget)) return null

  return (
    <p className="mt-6 text-sm">
      {budgets.items.length === 0 ? 'You spent' : 'You also spent'} {formatRupees(budgets.without_budget)} in categories without a budget.{' '}
      <Link to={`/?${new URLSearchParams({ range: 'month', ...period })}`} className="font-medium text-accent underline underline-offset-4">
        See all spending
      </Link>
    </p>
  )
}
