import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import { formatRupees } from '../lib/money'
import { monthName, type Period } from '../lib/period'
import { Block } from './Block'

type Data = { total: string; monthly: string; items: { id: number; name: string; owed: string; end: string }[] }

export function LoansWidget({ title, period }: { title: string; period: Period }) {
  const loans = useWidget<Data>('loans', period)

  return (
    <Block title={title} query={loans}>
      {({ total, monthly, items }) => (
        <>
          {items.length === 0 ? (
            <p className="mt-2">You have no loans to pay back.</p>
          ) : (
            <>
              <p className="mt-2 text-2xl font-semibold tabular-nums">{formatRupees(total)}</p>
              <p className="mt-1 text-sm text-muted">Still owed today, whatever period you chose. You pay {formatRupees(monthly)} each month.</p>
              <ul className="mt-3 text-sm">
                {items.map((loan) => (
                  <li key={loan.id} className="flex justify-between gap-4 border-b border-line py-2">
                    <span className="min-w-0 break-words">
                      {loan.name}
                      <span className="text-muted">, ends {monthName(loan.end)}</span>
                    </span>
                    <span className="tabular-nums">{formatRupees(loan.owed)}</span>
                  </li>
                ))}
              </ul>
            </>
          )}
          <Link to="/loans" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            {items.length === 0 ? 'Add a loan' : 'See your loans'}
          </Link>
        </>
      )}
    </Block>
  )
}
