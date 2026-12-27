import { Link } from 'react-router'
import { Logo } from '../../../components/Logo'
import { ThemeToggle } from '../../../components/ThemeToggle'
import { Piles } from '../coins'
import { last, links } from '../content'
import { dropCoins, rise, useMotion } from '../motion'
import { Action, Title, wrap } from '../parts'

export function LastCall() {
  const root = useMotion<HTMLElement>((section) => {
    rise(section)
    dropCoins(section, { scrollTrigger: { trigger: '[data-pile]', start: 'top 85%', once: true } })
  })

  return (
    <section ref={root} className="on-green overflow-clip">
      <div className={`${wrap} grid items-end gap-x-[5vw] gap-y-14 pt-24 lg:grid-cols-[1.1fr_1fr] lg:pt-36`}>
        <div className="lg:pb-24">
          <Title className="text-[clamp(3.25rem,7.6vw,9rem)]!">{last.title}</Title>
          <div data-rise className="mt-10">
            <Action to="/register" isLarge>
              Create your account
            </Action>
          </div>
        </div>
        <Piles className="pb-8 lg:[--thick:min(0.75vw,1.6svh)]" />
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
