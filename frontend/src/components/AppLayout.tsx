import { NavLink, Outlet } from 'react-router'
import { useGrants } from '../features/access/data'
import { useAlerts } from '../features/alerts/data'
import { isAdmin, useSignOut, type User } from '../features/auth/session'
import { Button } from './Button'
import { ErrorMessage } from './Message'
import { ThemeToggle } from './ThemeToggle'

// Each screen joins this list when it is built.
const screens = [
  { to: '/', label: 'Dashboard' },
  { to: '/alerts', label: 'Alerts' },
  { to: '/imports', label: 'Import' },
  { to: '/transactions', label: 'Transactions' },
  { to: '/recurring', label: 'Recurring' },
  { to: '/budgets', label: 'Budgets' },
  { to: '/goals', label: 'Goals' },
  { to: '/loans', label: 'Loans' },
  { to: '/people', label: 'Who owes what' },
  { to: '/forecast', label: 'Forecast' },
  { to: '/tags', label: 'Tags' },
  { to: '/net-worth', label: 'Net worth' },
  { to: '/reports', label: 'Reports' },
  { to: '/ledger', label: 'Ledger' },
  { to: '/months', label: 'Month close' },
  { to: '/settings/accounts', label: 'Bank accounts' },
  { to: '/settings/categories', label: 'Categories' },
  { to: '/settings/merchants', label: 'Shops and people' },
  { to: '/settings/rules', label: 'Keyword rules' },
  { to: '/settings/privacy', label: 'Privacy' },
]

export function AppLayout({ user }: { user: User }) {
  const signOut = useSignOut()
  const alerts = useAlerts().data?.alerts ?? []
  const counts: Record<string, { count: number; what: string }> = {
    '/alerts': { count: alerts.filter((alert) => !alert.is_read).length, what: 'not read' },
    '/settings/privacy': { count: useGrants().data?.meta.waiting ?? 0, what: 'to answer' },
  }

  return (
    <div className="flex min-h-screen">
      <aside className="sticky top-0 flex h-screen w-56 shrink-0 flex-col border-r border-line bg-surface p-4">
        <p className="px-2 font-semibold">Expense Tracker</p>
        <nav aria-label="Main" className="mt-6 flex min-h-0 flex-col gap-1 overflow-y-auto">
          {[...screens, ...(isAdmin(user) ? [{ to: '/admin', label: 'Admin' }] : [])].map((screen) => (
            <NavLink
              key={screen.to}
              to={screen.to}
              className={({ isActive }) => `rounded-md px-2 py-2 text-sm ${isActive ? 'bg-selected font-medium' : 'text-muted hover:text-ink'}`}
            >
              {screen.label}
              {counts[screen.to]?.count > 0 && (
                <span className="ml-2 rounded-full bg-accent px-2 py-0.5 text-xs font-medium text-accent-ink">
                  {counts[screen.to].count}
                  <span className="sr-only"> {counts[screen.to].what}</span>
                </span>
              )}
            </NavLink>
          ))}
        </nav>
        <div className="mt-auto flex shrink-0 flex-col items-start gap-1 pt-2">
          <p className="w-full truncate px-2 text-sm" title={user.email}>
            {user.name}
          </p>
          <ErrorMessage error={signOut.error} />
          <Button look="quiet" onClick={() => signOut.mutate()} disabled={signOut.isPending}>
            Sign out
          </Button>
          <ThemeToggle />
        </div>
      </aside>
      <main className="min-w-0 flex-1 px-8 py-8">
        <div className="max-w-6xl">
          <Outlet />
        </div>
      </main>
    </div>
  )
}
