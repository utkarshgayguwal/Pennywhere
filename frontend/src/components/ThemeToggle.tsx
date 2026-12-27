import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../lib/api'
import { applyTheme, currentTheme, type Theme } from '../lib/theme'

const icon = {
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: 'currentColor',
  strokeWidth: 2,
  strokeLinecap: 'round',
  strokeLinejoin: 'round',
  'aria-hidden': true,
} as const

function SunIcon() {
  return (
    <svg {...icon} className="size-4">
      <circle cx="12" cy="12" r="4" />
      <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
    </svg>
  )
}

function MoonIcon() {
  return (
    <svg {...icon} className="size-4">
      <path d="M20.5 14.1A8.5 8.5 0 1 1 9.9 3.5a7 7 0 0 0 10.6 10.6Z" />
    </svg>
  )
}

/** A switch between light (sun) and dark (moon). The knob sits behind the one in use. A guest has no account to save it in. */
export function ThemeToggle({ isGuest = false }: { isGuest?: boolean }) {
  const [theme, setTheme] = useState<Theme>(currentTheme)
  const save = useMutation({ mutationFn: (next: Theme) => api('PATCH', '/settings', { theme: next }) })
  const isDark = theme === 'dark'

  function toggle() {
    const next: Theme = isDark ? 'light' : 'dark'
    applyTheme(next)
    setTheme(next)
    if (!isGuest) save.mutate(next)
  }

  return (
    <button
      type="button"
      role="switch"
      aria-checked={isDark}
      aria-label="Dark mode"
      title={isDark ? 'Switch to light mode' : 'Switch to dark mode'}
      onClick={toggle}
      className="relative mx-2 flex h-8 min-h-0 w-15 shrink-0 items-center rounded-full border border-control bg-page after:absolute after:-inset-2"
    >
      <span
        className={`absolute left-0.5 size-6.5 rounded-full bg-accent transition-transform duration-200 motion-reduce:transition-none ${isDark ? 'translate-x-7' : ''}`}
      />
      <span className={`relative grid flex-1 place-items-center ${isDark ? 'text-muted' : 'text-accent-ink'}`}>
        <SunIcon />
      </span>
      <span className={`relative grid flex-1 place-items-center ${isDark ? 'text-accent-ink' : 'text-muted'}`}>
        <MoonIcon />
      </span>
    </button>
  )
}
