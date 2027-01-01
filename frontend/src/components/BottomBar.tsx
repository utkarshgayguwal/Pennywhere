import { NavLink } from 'react-router'
import { CountBadge, type Counts } from './CountBadge'
import { Icon } from './Icon'
import { screenGroups } from './screens'

/** The screens used most often, one tap away. The rest are in the menu. */
const tabs = ['/', '/transactions', '/imports', '/alerts'].flatMap((to) => screenGroups[0].screens.filter((screen) => screen.to === to))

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
          <Icon path={tab.icon} />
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
