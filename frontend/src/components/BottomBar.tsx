import { NavLink } from 'react-router'
import { CountBadge, type Counts } from './CountBadge'

/** The screens used most often, one tap away. The rest are in the menu. */
const tabs = [
  { to: '/', label: 'Dashboard', path: 'M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1Z' },
  { to: '/transactions', label: 'Transactions', path: 'M4 8h14m-3.5-3.5L18 8l-3.5 3.5M20 16H6m3.5-3.5L6 16l3.5 3.5' },
  { to: '/imports', label: 'Import', path: 'M12 15V4m-4 4 4-4 4 4M5 15v4a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4' },
  { to: '/alerts', label: 'Alerts', path: 'M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15ZM10 20.5h4' },
]

const item = 'relative flex min-h-14 flex-auto flex-col items-center justify-center gap-0.5 text-xs active:bg-selected'

type Props = { counts: Counts; isMenuOpen: boolean; onMenu: () => void }

/** Stands at the bottom of a phone or tablet, where the menu at the side has no room. */
export function BottomBar({ counts, isMenuOpen, onMenu }: Props) {
  return (
    <nav
      aria-label="Main"
      className="fixed inset-x-0 bottom-0 z-10 flex border-t border-line bg-surface pr-[env(safe-area-inset-right)] pb-[env(safe-area-inset-bottom)] pl-[env(safe-area-inset-left)] lg:hidden"
    >
      {tabs.map((tab) => (
        <NavLink key={tab.to} to={tab.to} className={({ isActive }) => `${item} ${isActive ? 'font-medium text-accent' : 'text-muted'}`}>
          <Icon path={tab.path} />
          {tab.label}
          <CountBadge of={counts[tab.to]} className="absolute top-1 left-1/2 ml-1.5" />
        </NavLink>
      ))}
      <button type="button" aria-haspopup="dialog" aria-expanded={isMenuOpen} className={`${item} text-muted`} onClick={onMenu}>
        <Icon path="M4 7h16M4 12h16M4 17h16" />
        Menu
        {/* Alerts has a place of its own in this bar. */}
        <CountBadge of={counts['/settings/privacy']} className="absolute top-1 left-1/2 ml-1.5" />
      </button>
    </nav>
  )
}

function Icon({ path }: { path: string }) {
  return (
    <svg viewBox="0 0 24 24" className="size-6" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
      <path d={path} />
    </svg>
  )
}
