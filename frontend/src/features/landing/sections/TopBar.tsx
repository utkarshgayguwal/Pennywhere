import { Logo } from '../../../components/Logo'
import { ThemeToggle } from '../../../components/ThemeToggle'
import { links } from '../content'
import { Action, wrap } from '../parts'

export function TopBar() {
  return (
    <header className="on-green sticky top-0 z-20 pt-[env(safe-area-inset-top)]">
      <div className={`${wrap} flex h-16 items-center gap-2 sm:gap-6`}>
        <a href="#top" aria-label="Pennywhere, to the top" className="py-2">
          <Logo />
        </a>
        <nav aria-label="On this page" className="hidden gap-1 text-base lg:flex">
          {links.map((link) => (
            <a key={link.to} href={link.to} className="rounded-full px-3 py-2 text-muted hover:bg-selected hover:text-ink">
              {link.label}
            </a>
          ))}
        </nav>
        <div className="ml-auto flex items-center gap-2">
          <span className="hidden sm:block">
            <ThemeToggle isGuest />
          </span>
          <Action to="/sign-in" look="secondary">
            Sign in
          </Action>
          {/* The smallest phones have no room for it; the same button is right below. */}
          <span className="max-[25rem]:hidden">
            <Action to="/register">Create account</Action>
          </span>
        </div>
      </div>
    </header>
  )
}
