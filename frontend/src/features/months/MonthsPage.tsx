import { Link } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { momentName } from '../../lib/date'
import { monthName } from '../../lib/period'
import { statusNames, useMonths } from './data'

export function MonthsPage() {
  const months = useMonths()

  return (
    <>
      <h1 className="text-2xl font-semibold">Month close</h1>
      <p className="mt-1 max-w-prose text-muted">
        Check a month against your bank, then close it so that its totals stay the same. Closing is optional, and you can reopen a month at any time.
      </p>
      <div className="mt-6">
        <ErrorMessage error={months.error} />
        {months.isPending && <p className="text-muted">Loading…</p>}
        {months.data?.length === 0 && (
          <p>
            There is nothing to close yet.{' '}
            <Link to="/imports" className="font-medium text-accent underline underline-offset-4">
              Import a statement
            </Link>{' '}
            first.
          </p>
        )}
        {months.data && months.data.length > 0 && (
          <table className="list-table w-full max-w-xl text-left text-sm">
            <thead className="text-muted">
              <tr className="border-b border-line">
                <th className="py-2 pr-4 font-medium">Month</th>
                <th className="py-2 pr-4 font-medium">Status</th>
                <th className="py-2 font-medium">Closed on</th>
              </tr>
            </thead>
            <tbody>
              {months.data.map((month) => (
                <tr key={month.month} className="border-b border-line">
                  <td className="py-3 pr-4">
                    <Link to={`/months/${month.month}`} className="font-medium text-accent underline underline-offset-4">
                      {monthName(month.month)}
                    </Link>
                  </td>
                  <td data-place="end" className="py-3 pr-4">{month.has_ended ? statusNames[month.status] : 'Not over yet'}</td>
                  <td data-label="Closed on" className="py-3">{month.closed_at ? momentName(month.closed_at) : ''}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </>
  )
}
