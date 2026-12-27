import type { ReactNode } from 'react'
import { Link } from 'react-router'

const looks = {
  primary: 'bg-accent text-accent-ink hover:opacity-90',
  secondary: 'border border-control hover:bg-selected',
}

type ActionProps = { to: string; look?: keyof typeof looks; isLarge?: boolean; children: ReactNode }

/** A link that looks like a button. A place on this page is a plain link, so the browser scrolls there. */
export function Action({ to, look = 'primary', isLarge = false, children }: ActionProps) {
  const size = isLarge ? 'min-h-13 px-5 text-base sm:min-h-14 sm:px-7 sm:text-lg' : 'min-h-11 px-4 text-base'
  const style = `inline-flex items-center justify-center rounded-full font-semibold whitespace-nowrap transition-[scale,opacity,background-color] duration-150 active:scale-97 motion-reduce:transition-none ${size} ${looks[look]}`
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

/** The page uses the width of a large screen. */
export const wrap = 'mx-auto w-full max-w-[110rem] px-4 sm:px-8 lg:px-[4vw]'

export function Title({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <h2 data-rise className={`landing-title text-[clamp(2.75rem,6.4vw,7rem)] ${className}`}>
      {children}
    </h2>
  )
}

export function Line({ name, value, dot }: { name: ReactNode; value: ReactNode; dot?: string }) {
  return (
    <div className="flex items-center justify-between gap-4 border-b border-line py-2.5 last:border-0">
      <span className="flex min-w-0 items-center gap-3">
        {dot && <span className="size-3.5 shrink-0 rounded-full" style={{ background: dot }} />}
        {name}
      </span>
      <span className="whitespace-nowrap tabular-nums">{value}</span>
    </div>
  )
}
