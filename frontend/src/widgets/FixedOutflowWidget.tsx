import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import { formatRupees } from '../lib/money'
import { dayName, type Period } from '../lib/period'
import { Block } from './Block'

type Outflow = { monthly_total: string; count: number; suggestions: number; next: { id: number; name: string; date: string; amount: string }[] }

export function FixedOutflowWidget({ title, period }: { title: string; period: Period }) {
  const outflow = useWidget<Outflow>('fixed_outflow', period)

  return (
    <Block title={title} query={outflow}>
      {(data) => (
        <>
          {data.count > 0 ? <p className="mt-2 text-2xl font-semibold">{formatRupees(data.monthly_total)}</p> : <p className="mt-2">You have no recurring payments yet.</p>}
          {data.next.length > 0 && (
            <ul className="mt-3 text-sm">
              {data.next.map((payment) => (
                <li key={`${payment.id} ${payment.date}`} className="flex gap-4 border-b border-line py-2">
                  <span className="min-w-0 flex-1 truncate" title={payment.name}>
                    {payment.name}
                  </span>
                  <span className="text-muted">{dayName(payment.date)}</span>
                  <span className="tabular-nums">{formatRupees(payment.amount)}</span>
                </li>
              ))}
            </ul>
          )}
          <Link to="/recurring" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            {data.suggestions > 0 ? `Check ${data.suggestions} that may repeat` : 'See recurring payments'}
          </Link>
        </>
      )}
    </Block>
  )
}
