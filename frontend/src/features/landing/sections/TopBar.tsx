import { useEffect, useState } from 'react'
import { Logo } from '../../../components/Logo'
import { ThemeToggle } from '../../../components/ThemeToggle'
import { links } from '../content'
import { Action, wrap } from '../parts'

/** The link of the part of the page that is in the middle of the window, or of the last one before it. */
function useCurrentLink(): string | undefined {
  const [current, setCurrent] = useState<string>()

  useEffect(() => {
    if (!('IntersectionObserver' in window)) return
    const places = links.map(({ to }) => document.querySelector(to)!)
    const look = () => {
      const passed = places.filter((place) => place.getBoundingClientRect().top < window.innerHeight / 2)
      setCurrent(passed.length ? `#${passed[passed.length - 1].id}` : undefined)
    }
    const sight = new IntersectionObserver(look, { rootMargin: '-50% 0px' })
    document.querySelectorAll('.landing section').forEach((section) => sight.observe(section))
    return () => sight.disconnect()
  }, [])

  return current
}

export function TopBar({ isPaused, onPause }: { isPaused: boolean; onPause: (isPaused: boolean) => void }) {
  const current = useCurrentLink()

  return (
    <header className="sticky top-0 z-20 bg-page pt-[env(safe-area-inset-top)]">
      <div className={`${wrap} flex h-16 items-center gap-2 sm:gap-6`}>
        <a href="#top" aria-label="Pennywhere, to the top" className="py-2">
          <Logo />
        </a>
        <nav aria-label="On this page" className="hidden gap-1 text-base lg:flex">
          {links.map((link) => (
            <a key={link.to} href={link.to} aria-current={current === link.to ? 'location' : undefined} className="rounded-full px-3 py-2 text-muted hover:bg-selected hover:text-ink aria-[current]:bg-selected aria-[current]:text-ink">
              {link.label}
            </a>
          ))}
        </nav>
        <div className="ml-auto flex items-center gap-2">
          {/* Someone whose device asks for less motion sees no motion, so there is nothing to pause. */}
          <button type="button" aria-pressed={isPaused} aria-label="Pause the moving pictures" title={isPaused ? 'Play' : 'Pause'} className="grid size-11 place-items-center rounded-full text-muted hover:bg-selected hover:text-ink motion-reduce:hidden" onClick={() => onPause(!isPaused)}>
            <svg viewBox="0 0 24 24" className="size-5" fill="currentColor" aria-hidden>
              {isPaused ? <path d="M8 5v14l11-7Z" /> : <path d="M7 5h3.5v14H7Zm6.5 0H17v14h-3.5Z" />}
            </svg>
          </button>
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
      <span className="landing-way" aria-hidden />
    </header>
  )
}
