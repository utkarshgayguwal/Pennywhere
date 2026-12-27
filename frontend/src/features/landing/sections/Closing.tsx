import { Link } from 'react-router'
import { Logo } from '../../../components/Logo'
import { ThemeToggle } from '../../../components/ThemeToggle'
import { last, links } from '../content'
import { rise, useMotion } from '../motion'
import { Action, Title, wrap } from '../parts'

export function LastCall() {
  const root = useMotion<HTMLElement>(rise)

  return (
    <section ref={root} className="bg-(--deep) text-white">
      <div className={`${wrap} py-24 lg:py-36`}>
        <Title className="max-w-[15ch]! text-[clamp(2.75rem,8vw,6rem)]!">{last.title}</Title>
        <div data-rise className="mt-10">
          <Action to="/register" look="bright">
            Create your account
          </Action>
        </div>
      </div>
    </section>
  )
}

export function Footer() {
  return (
    <footer className={`${wrap} pt-12 pb-[max(3rem,env(safe-area-inset-bottom))] text-base`}>
      <div className="flex flex-wrap items-center justify-between gap-6">
        <Logo />
        <nav aria-label="Footer" className="flex flex-wrap gap-x-6">
          {links.map((link) => (
            <a key={link.to} href={link.to} className="py-2 text-muted hover:text-ink">
              {link.label}
            </a>
          ))}
          <Link to="/sign-in" className="py-2 text-muted hover:text-ink">
            Sign in
          </Link>
        </nav>
        <ThemeToggle isGuest />
      </div>
      <p className="mt-6 text-muted">All figures on this page are made up. Pennywhere gives no investment advice.</p>
    </footer>
  )
}
