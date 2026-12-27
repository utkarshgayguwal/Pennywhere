import { Link } from 'react-router'
import { AlertLine } from '../features/alerts/AlertLine'
import type { Alert } from '../features/alerts/data'
import { useWidget } from '../features/dashboard/data'
import type { Period } from '../lib/period'
import { Block } from './Block'

export function AlertsWidget({ title, period }: { title: string; period: Period }) {
  const alerts = useWidget<{ count: number; items: Alert[] }>('alerts', period)

  return (
    <Block title={title} query={alerts}>
      {({ count, items }) => (
        <>
          {count === 0 && <p className="mt-2">Nothing needs your attention.</p>}
          <ul>
            {items.map((alert) => (
              <li key={alert.key} className="border-b border-line py-3">
                <AlertLine alert={alert} />
              </li>
            ))}
          </ul>
          <Link to="/alerts" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            {count > items.length ? `See all ${count} alerts` : 'Go to alerts'}
          </Link>
        </>
      )}
    </Block>
  )
}
