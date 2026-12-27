import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import type { NetWorth } from '../features/networth/data'
import { NetWorthLine } from '../features/networth/NetWorthChart'
import { changeText } from '../features/networth/words'
import { formatRupees } from '../lib/money'
import type { Period } from '../lib/period'
import { Block } from './Block'

type Data = Pick<NetWorth, 'net_worth' | 'owned' | 'owed' | 'change' | 'months'>

export function NetWorthWidget({ title, period }: { title: string; period: Period }) {
  const netWorth = useWidget<Data>('net_worth', period)

  return (
    <Block title={title} query={netWorth}>
      {({ net_worth, owned, owed, change, months }) => (
        <>
          {months.length === 0 ? (
            <p className="mt-2">There is nothing to add up yet.</p>
          ) : (
            <>
              <p className="mt-2 text-2xl font-semibold tabular-nums">{formatRupees(net_worth)}</p>
              <p className="mt-1 text-sm text-muted">
                As of today, whatever period you chose. You own {formatRupees(owned)} and owe {formatRupees(owed)}.{change && ` ${changeText(change)}`}
              </p>
              {months.length > 1 && <NetWorthLine months={months} />}
            </>
          )}
          <Link to="/net-worth" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            See your net worth
          </Link>
        </>
      )}
    </Block>
  )
}
