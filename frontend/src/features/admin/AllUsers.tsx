import { useState } from 'react'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { MonthTable } from './MonthTable'
import { useAllUserTotals } from './data'

const spans = [
  { months: 1, label: 'Last month' },
  { months: 3, label: 'Last 3 months' },
  { months: 6, label: 'Last 6 months' },
  { months: 12, label: 'Last 12 months' },
]

export function AllUsers() {
  const [months, setMonths] = useState(3)
  const totals = useAllUserTotals(months)

  return (
    <section className="mt-10">
      <h2 className="text-lg font-semibold">Spending of all users together</h2>
      <p className="mt-1 max-w-prose text-sm text-muted">
        Only months that have ended. An amount is shown, and counted in the totals, only when at least {totals.data?.least_users ?? 10} people are in it, so that nobody’s own
        spending can be worked out.
      </p>
      <div className="mt-3 w-56">
        <SelectField label="Period" value={months} onChange={(event) => setMonths(Number(event.target.value))}>
          {spans.map((span) => (
            <option key={span.months} value={span.months}>
              {span.label}
            </option>
          ))}
        </SelectField>
      </div>
      <div className="mt-4">
        <ErrorMessage error={totals.error} />
        {totals.isPending && <p className="text-muted">Loading…</p>}
        {totals.data?.categories.length === 0 && <p>No category had at least {totals.data.least_users} people in a month, so there is nothing to show.</p>}
        {totals.data && totals.data.categories.length > 0 && (
          <MonthTable heading="Category" months={totals.data.months} rows={totals.data.categories} last={{ name: 'All of these', amounts: totals.data.amounts, total: totals.data.total }} />
        )}
      </div>
    </section>
  )
}
