import { NavLink } from 'react-router'
import { CountBadge, type Counts } from './CountBadge'
import { Icon } from './Icon'
import { adminScreen, screenGroups } from './screens'

type Props = { counts: Counts; withAdmin: boolean; columns?: boolean; onChoose?: () => void }

/** The links to all screens. In columns they fit on a phone without much scrolling. */
export function ScreenLinks({ counts, withAdmin, columns = false, onChoose }: Props) {
  return screenGroups.map(({ name, screens }, index) => {
    const isLast = index === screenGroups.length - 1
    return (
      <div key={name ?? 'first'}>
        {name && <h2 className="px-2 pt-4 pb-1 text-sm font-medium">{name}</h2>}
        <ul className={columns ? 'grid grid-cols-2 gap-x-2 sm:grid-cols-3' : ''}>
          {[...screens, ...(isLast && withAdmin ? [adminScreen] : [])].map((screen) => (
            <li key={screen.to}>
              <NavLink
                to={screen.to}
                onClick={onChoose}
                className={({ isActive }) =>
                  `flex min-h-9 items-center gap-2.5 rounded-md px-2 py-1.5 text-sm active:bg-selected pointer-coarse:min-h-11 ${isActive ? 'bg-selected font-medium' : 'text-muted hover:text-ink'}`
                }
              >
                <Icon path={screen.icon} className="size-5" />
                {screen.label}
                <CountBadge of={counts[screen.to]} />
              </NavLink>
            </li>
          ))}
        </ul>
      </div>
    )
  })
}
