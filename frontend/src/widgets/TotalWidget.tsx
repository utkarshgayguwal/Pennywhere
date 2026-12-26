import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import { formatRupees } from '../lib/money'
import { dayName, type Period } from '../lib/period'
import { Block } from './Block'

type Total = { amount: string; change: string; previous: { amount: string; from: string; to: string } }

const kinds = { spent: 'expense', earned: 'income', invested: 'investment' } as const

type Props = { type: keyof typeof kinds; title: string; period: Period }

export function TotalWidget({ type, title, period }: Props) {
  const total = useWidget<Total>(type, period)

  return (
    <Block title={title} query={total}>
      {({ amount, change, previous }) => (
        <>
          <p className="mt-2 text-2xl font-semibold">
            <Link to={`/transactions?${new URLSearchParams({ kind: kinds[type], ...period })}`} className="hover:underline" title="See the transactions">
              {formatRupees(amount)}
            </Link>
          </p>
          <p className="mt-1 text-sm text-muted">
            {comparison(change)} {dayName(previous.from)} to {dayName(previous.to)}
          </p>
        </>
      )}
    </Block>
  )
}

function comparison(change: string): string {
  if (/^-?0\.00$/.test(change)) return 'The same as'
  return change.startsWith('-') ? `${formatRupees(change.slice(1))} less than` : `${formatRupees(change)} more than`
}
