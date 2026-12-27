import { Link, NavLink, Outlet } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { addressOf, useDeleteView, useSavedViews, type Screen } from './data'
import { isMoving, movingDates } from './movingDates'

const reports = [
  { to: '/reports/money-flow', label: 'Money flow' },
  { to: '/reports/categories', label: 'Categories by month' },
]

const screenNames: Record<Screen, string> = { transactions: 'Transactions', money_flow: 'Money flow', categories: 'Categories by month' }

/** What all reports share. The report itself is the inner route. */
export function ReportsPage() {
  return (
    <>
      <h1 className="text-2xl font-semibold">Reports</h1>
      <Saved />
      <nav aria-label="Reports" className="mt-6 flex gap-6 border-b border-line">
        {reports.map((report) => (
          <NavLink
            key={report.to}
            to={report.to}
            className={({ isActive }) => `-mb-px border-b-2 py-2 text-sm font-medium ${isActive ? 'border-accent' : 'border-transparent text-muted hover:text-ink'}`}
          >
            {report.label}
          </NavLink>
        ))}
      </nav>
      <div className="mt-6">
        <Outlet />
      </div>
    </>
  )
}

function Saved() {
  const views = useSavedViews()
  const remove = useDeleteView()

  return (
    <section>
      <ErrorMessage error={views.error ?? remove.error} />
      {views.data && views.data.length > 0 && (
        <>
          <h2 className="mt-4 font-semibold">Saved</h2>
          <ul className="mt-1 max-w-3xl text-sm">
            {views.data.map((view) => (
              <li key={view.id} className="flex items-center gap-4 border-b border-line py-1">
                <span className="min-w-0 flex-1 py-1 sm:flex sm:justify-between sm:gap-4">
                  <Link to={addressOf(view)} className="font-medium break-words text-accent underline underline-offset-4">
                    {view.name}
                  </Link>
                  <span className="text-muted max-sm:block">{screenNames[view.screen]}{view.screen === 'transactions' && isMoving(view.filters.range) && `, ${movingDates[view.filters.range].toLowerCase()}`}</span>
                </span>
                <Button look="quiet" aria-label={`Remove ${view.name}`} disabled={remove.isPending} onClick={() => remove.mutate(view.id)}>
                  Remove
                </Button>
              </li>
            ))}
          </ul>
        </>
      )}
    </section>
  )
}
