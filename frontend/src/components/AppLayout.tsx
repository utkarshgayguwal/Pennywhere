import { useEffect, useState } from 'react'
import { Outlet, useLocation, useNavigationType } from 'react-router'
import { useGrants } from '../features/access/data'
import { useAlerts } from '../features/alerts/data'
import { ConfirmEmailNotice } from '../features/auth/ConfirmEmailNotice'
import { isAdmin, useSignOut, type User } from '../features/auth/session'
import { BottomBar } from './BottomBar'
import { Button } from './Button'
import type { Counts } from './CountBadge'
import { Dialog } from './Dialog'
import { Logo } from './Logo'
import { ErrorMessage } from './Message'
import { ScreenLinks } from './ScreenLinks'
import { ThemeToggle } from './ThemeToggle'

export function AppLayout({ user }: { user: User }) {
  const [isMenuOpen, setIsMenuOpen] = useState(false)
  const alerts = useAlerts().data?.alerts ?? []
  const counts: Counts = {
    '/alerts': { count: alerts.filter((alert) => !alert.is_read).length, what: 'not read' },
    '/settings/privacy': { count: useGrants().data?.meta.waiting ?? 0, what: 'to answer' },
  }
  useStartAtTop()

  return (
    <div className="flex min-h-dvh">
      <aside className="sticky top-0 hidden h-dvh w-64 shrink-0 flex-col border-r border-line bg-surface p-4 lg:flex">
        <p className="px-2">
          <Logo />
        </p>
        <nav aria-label="Main" className="mt-4 min-h-0 overflow-y-auto overscroll-contain">
          <ScreenLinks counts={counts} withAdmin={isAdmin(user)} />
        </nav>
        <div className="mt-auto flex shrink-0 flex-col items-start gap-2 border-t border-line pt-3">
          <Account user={user} />
        </div>
      </aside>
      <main className="min-w-0 flex-1 pt-[max(1.5rem,env(safe-area-inset-top))] pr-[max(1rem,env(safe-area-inset-right))] pb-[calc(6rem+env(safe-area-inset-bottom))] pl-[max(1rem,env(safe-area-inset-left))] sm:px-8 lg:py-8">
        <div className="mx-auto max-w-6xl">
          {!user.is_email_confirmed && <ConfirmEmailNotice email={user.email} />}
          <Outlet />
        </div>
      </main>
      <BottomBar counts={counts} isMenuOpen={isMenuOpen} onMenu={() => setIsMenuOpen(true)} />
      {isMenuOpen && (
        <Dialog title={<Logo />} onClose={() => setIsMenuOpen(false)} isMenu>
          <nav aria-label="All screens" className="-mx-2 -mt-2">
            <ScreenLinks counts={counts} withAdmin={isAdmin(user)} columns onChoose={() => setIsMenuOpen(false)} />
          </nav>
          <div className="-mx-2 mt-4 border-t border-line pt-4">
            <Account user={user} />
          </div>
        </Dialog>
      )}
    </div>
  )
}

function Account({ user }: { user: User }) {
  const signOut = useSignOut()

  return (
    <>
      <p className="w-full truncate px-2 text-sm" title={user.email}>
        {user.name}
      </p>
      <ErrorMessage error={signOut.error} />
      <div className="flex w-full items-center justify-between">
        <Button look="quiet" onClick={() => signOut.mutate()} disabled={signOut.isPending}>
          Sign out
        </Button>
        <ThemeToggle />
      </div>
    </>
  )
}

/** A new screen starts at its top. Going back keeps the place, which the browser remembers. */
function useStartAtTop() {
  const { pathname } = useLocation()
  const type = useNavigationType()

  useEffect(() => {
    if (type !== 'POP') window.scrollTo(0, 0)
  }, [pathname, type])
}
