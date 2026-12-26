import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { NavLink, Outlet } from 'react-router'
import { useSignOut, type User } from '../features/auth/session'
import { api } from '../lib/api'
import { applyTheme, currentTheme, type Theme } from '../lib/theme'
import { Button } from './Button'
import { ErrorMessage } from './Message'

// Each screen joins this list when it is built.
const screens = [
  { to: '/imports', label: 'Import' },
  { to: '/settings/accounts', label: 'Bank accounts' },
  { to: '/settings/categories', label: 'Categories' },
]

function ThemeToggle() {
  const [theme, setTheme] = useState<Theme>(currentTheme)
  const save = useMutation({ mutationFn: (next: Theme) => api('PATCH', '/settings', { theme: next }) })
  const next: Theme = theme === 'dark' ? 'light' : 'dark'

  return (
    <Button
      look="quiet"
      onClick={() => {
        applyTheme(next)
        setTheme(next)
        save.mutate(next)
      }}
    >
      {next === 'dark' ? 'Dark mode' : 'Light mode'}
    </Button>
  )
}

export function AppLayout({ user }: { user: User }) {
  const signOut = useSignOut()

  return (
    <div className="flex min-h-screen">
      <aside className="sticky top-0 flex h-screen w-56 shrink-0 flex-col border-r border-line bg-surface p-4">
        <p className="px-2 font-semibold">Expense Tracker</p>
        <nav aria-label="Main" className="mt-6 flex flex-col gap-1">
          {screens.map((screen) => (
            <NavLink
              key={screen.to}
              to={screen.to}
              className={({ isActive }) => `rounded-md px-2 py-2 text-sm ${isActive ? 'bg-selected font-medium' : 'text-muted hover:text-ink'}`}
            >
              {screen.label}
            </NavLink>
          ))}
        </nav>
        <div className="mt-auto flex flex-col items-start gap-1">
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
        <div className="max-w-4xl">
          <Outlet />
        </div>
      </main>
    </div>
  )
}
