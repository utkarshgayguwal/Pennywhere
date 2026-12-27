import type { ReactNode } from 'react'
import { Link } from 'react-router'

const looks = {
  primary: 'bg-accent text-accent-ink hover:opacity-90',
  secondary: 'border border-control hover:bg-selected',
  // On the dark green parts of the page, in both themes.
  bright: 'bg-(--deep-bright) text-[#0d1f18] hover:opacity-90',
}

type ActionProps = { to: string; look?: keyof typeof looks; children: ReactNode; className?: string }

/** A link that looks like a button. A place on this page is a plain link, so the browser scrolls there. */
export function Action({ to, look = 'primary', children, className = '' }: ActionProps) {
  const style = `inline-flex min-h-12 items-center justify-center rounded-md px-5 text-base font-semibold whitespace-nowrap transition-[scale,opacity,background-color] duration-150 active:scale-97 motion-reduce:transition-none ${looks[look]} ${className}`
  return to.startsWith('#') ? (
    <a href={to} className={style}>
      {children}
    </a>
  ) : (
    <Link to={to} className={style}>
      {children}
    </Link>
  )
}

export const wrap = 'mx-auto w-full max-w-6xl px-4 sm:px-8'

export function Title({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <h2 data-rise className={`landing-title max-w-[16ch] text-[clamp(2.25rem,5.5vw,4rem)] ${className}`}>
      {children}
    </h2>
  )
}

/** A piece of the app, drawn with the page's own made-up figures. */
export function Panel({ children, className = '', label }: { children: ReactNode; className?: string; label?: string }) {
  return (
    <div role={label ? 'img' : undefined} aria-label={label} className={`rounded-xl border border-line bg-surface p-4 text-base sm:p-6 ${className}`}>
      {children}
    </div>
  )
}

export function Line({ name, value, dot, strong = false }: { name: ReactNode; value: ReactNode; dot?: string; strong?: boolean }) {
  return (
    <div className={`flex items-center justify-between gap-4 border-b border-line py-2 last:border-0 ${strong ? 'font-semibold' : ''}`}>
      <span className="flex min-w-0 items-center gap-2.5">
        {dot && <span className="size-3 shrink-0 rounded-sm" style={{ background: dot }} />}
        {name}
      </span>
      <span className="whitespace-nowrap tabular-nums">{value}</span>
    </div>
  )
}
