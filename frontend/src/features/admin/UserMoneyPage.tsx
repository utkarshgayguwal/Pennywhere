import { useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { PeriodBar } from '../../components/PeriodBar'
import { usePeriod } from '../../components/usePeriod'
import { ApiError } from '../../lib/api'
import { formatDate, momentTime } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import type { Period } from '../../lib/period'
import { MonthTable } from './MonthTable'
import { useUserTotals, useUserTransactions, type SharedTransaction } from './data'

/** One user's money, for an admin that the user allowed to see it. The server refuses everyone else, and writes down each look. */
export function UserMoneyPage() {
  const userId = Number(useParams().id)
  const [params, setParams] = useSearchParams()
  const { range, period, show, changeRange, step } = usePeriod('month')
  const isList = params.get('show') === 'transactions'
  const choose = (next: 'totals' | 'transactions') => setParams({ range, ...period, show: next })

  return (
    <>
      <Link to="/admin" className="text-sm text-muted underline underline-offset-4 hover:text-ink">
        Back to Admin
      </Link>
      <div role="group" aria-label="Show" className="mt-4 flex gap-6 border-b border-line">
        {(['totals', 'transactions'] as const).map((view) => (
          <button
            key={view}
            type="button"
            aria-pressed={isList === (view === 'transactions')}
            className="-mb-px border-b-2 border-transparent py-2 font-medium text-muted hover:text-ink aria-pressed:border-accent aria-pressed:text-ink"
            onClick={() => choose(view)}
          >
            {view === 'totals' ? 'Totals' : 'Transactions'}
          </button>
        ))}
      </div>
      <div className="mt-6">
        <PeriodBar range={range} period={period} onRange={changeRange} onStep={step} onDates={(next) => show('custom', next)} />
      </div>
      {isList ? <Transactions key={period.from + period.to} userId={userId} period={period} /> : <Totals userId={userId} period={period} />}
    </>
  )
}

function Heading({ name, expiresAt }: { name: string; expiresAt: string }) {
  return (
    <>
      <h1 className="text-2xl font-semibold break-words">{name}</h1>
      <p className="mt-1 text-sm text-muted">You can see this until {momentTime(expiresAt)}. {name} sees each time you look.</p>
    </>
  )
}

function Problem({ error }: { error: Error | null }) {
  return error instanceof ApiError && error.status === 403 ? <p>This user does not allow you to see this, or not any more. You can ask on the Admin screen.</p> : <ErrorMessage error={error} />
}

function Totals({ userId, period }: { userId: number; period: Period }) {
  const totals = useUserTotals(userId, period)
  if (!totals.data) return <div className="mt-6">{totals.isPending ? <p className="text-muted">Loading…</p> : <Problem error={totals.error} />}</div>
  const { name, expires_at, months, earned, spent, invested, categories } = totals.data

  return (
    <div className="mt-6">
      <Heading name={name} expiresAt={expires_at} />
      <div className="mt-6">
        <MonthTable heading="Money" months={months} rows={[{ name: 'Earned', ...earned }, { name: 'Spent', ...spent }, { name: 'Invested', ...invested }]} />
      </div>
      <h2 className="mt-8 text-lg font-semibold">Spending by category</h2>
      <div className="mt-3">{categories.length === 0 ? <p>Nothing was spent in this period.</p> : <MonthTable heading="Category" months={months} rows={categories} />}</div>
    </div>
  )
}

function Transactions({ userId, period }: { userId: number; period: Period }) {
  const [page, setPage] = useState(1)
  const list = useUserTransactions(userId, period, page)
  if (!list.data) return <div className="mt-6">{list.isPending ? <p className="text-muted">Loading…</p> : <Problem error={list.error} />}</div>
  const { items, meta } = list.data

  return (
    <div className="mt-6">
      <Heading name={meta.name} expiresAt={meta.expires_at} />
      {items.length === 0 ? (
        <p className="mt-6">There are no transactions in this period.</p>
      ) : (
        <table className="mt-6 list-table w-full table-fixed text-left text-sm">
          <thead className="text-muted">
            <tr className="border-b border-line">
              <th className="w-28 py-2 pr-4 font-medium">Date</th>
              <th className="py-2 pr-4 font-medium">Shop</th>
              <th className="py-2 pr-4 font-medium">Category</th>
              <th className="w-36 py-2 text-right font-medium">Amount</th>
            </tr>
          </thead>
          <tbody>
            {items.map((item) => (
              <Payment key={item.id} item={item} />
            ))}
          </tbody>
        </table>
      )}
      <Pager meta={meta} onChange={setPage} />
    </div>
  )
}

function Payment({ item }: { item: SharedTransaction }) {
  return (
    <tr className="border-b border-line align-top">
      <td className="py-2 pr-4 tabular-nums max-md:text-muted">{formatDate(item.date)}</td>
      <td data-place="wide" className="py-2 pr-4 break-words">{item.payee ?? <span className="text-muted">{item.by_hand ? 'Added by hand' : 'Not known'}</span>}</td>
      <td data-label="Category" className="py-2 pr-4 break-words">
        {item.parts.length === 1 ? (
          item.parts[0].category
        ) : (
          <span>
            {item.parts.map((part, index) => (
              <span key={index} className="block">
                {part.category} {formatRupees(part.amount)}
              </span>
            ))}
          </span>
        )}
      </td>
      <td data-place="end" className="py-2 text-right tabular-nums max-md:font-medium">
        {item.direction === 'in' ? '+' : '−'}
        {formatRupees(item.amount)}
      </td>
    </tr>
  )
}
