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
