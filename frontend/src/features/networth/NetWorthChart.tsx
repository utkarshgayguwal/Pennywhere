import { CartesianGrid, Line, LineChart, ReferenceLine, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { formatDate } from '../../lib/date'
import { chartPoint, formatRupees, shortRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import type { Month } from './data'

export function NetWorthChart({ months }: { months: Month[] }) {
  return (
    <section className="mt-8">
      <h2 className="text-lg font-semibold">Month by month</h2>
      {months.length > 1 ? (
        <NetWorthLine months={months} />
      ) : (
        <p className="mt-2 text-sm">Your records start this month. A line appears here once there is a second month to compare with.</p>
      )}
      <details className="mt-3 text-sm">
        <summary className="cursor-pointer text-muted">Show the numbers</summary>
        <table className="list-table mt-2 w-full max-w-3xl text-left">
          <thead className="text-muted">
            <tr className="border-b border-line">
              <th className="py-2 font-medium">At the end of</th>
              <th className="py-2 text-right font-medium">You own</th>
              <th className="py-2 text-right font-medium">You owe</th>
              <th className="py-2 text-right font-medium">Net worth</th>
            </tr>
          </thead>
          <tbody>
            {months.toReversed().map((month) => (
              <tr key={month.month} className="border-b border-line tabular-nums">
                <td data-place="wide" className="py-2 max-md:font-medium">{formatDate(month.day)}</td>
                <td data-label="You own" className="py-2 text-right">{formatRupees(month.owned)}</td>
                <td data-label="You owe" className="py-2 text-right">{formatRupees(month.owed)}</td>
                <td data-label="Net worth" className="py-2 text-right">{formatRupees(month.net_worth)}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </details>
    </section>
  )
}

/** For readers of the screen only, so show the numbers beside it as text. */
export function NetWorthLine({ months }: { months: Month[] }) {
  return (
    <div className="mt-3 h-64" aria-hidden>
      <ResponsiveContainer>
        <LineChart data={months.map((month) => ({ ...month, point: chartPoint(month.net_worth) }))} margin={{ top: 8, right: 12, bottom: 0, left: 0 }} accessibilityLayer={false}>
          <CartesianGrid vertical={false} stroke="var(--line)" />
          <XAxis dataKey="month" tickFormatter={monthName} tickLine={false} axisLine={{ stroke: 'var(--line)' }} tick={{ fill: 'var(--muted)', fontSize: 12 }} minTickGap={24} />
          <YAxis width={60} domain={domainOf(months)} tickFormatter={shortRupees} tickLine={false} axisLine={false} tick={{ fill: 'var(--muted)', fontSize: 12 }} />
          <ReferenceLine y={0} stroke="var(--control)" />
          <Tooltip cursor={{ stroke: 'var(--control)' }} content={({ active, payload }) => (active && payload?.[0] ? <Details month={payload[0].payload as Month} /> : null)} />
          <Line
            dataKey="point"
            stroke="var(--accent)"
            strokeWidth={2}
            dot={{ r: 4, fill: 'var(--accent)', stroke: 'var(--page)', strokeWidth: 2 }}
            activeDot={{ r: 5, fill: 'var(--accent)', stroke: 'var(--page)', strokeWidth: 2 }}
            isAnimationActive={false}
          />
        </LineChart>
      </ResponsiveContainer>
    </div>
  )
}

/** Always with zero in it, so that a small change doesn't look like a big one. */
function domainOf(months: Month[]): [0 | 'auto', 0 | 'auto'] {
  const isBelow = (month: Month) => month.net_worth.startsWith('-')
  return [months.some(isBelow) ? 'auto' : 0, months.every(isBelow) ? 0 : 'auto']
}

function Details({ month }: { month: Month }) {
  return (
    <div className="rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums">
      <p className="font-medium">{formatDate(month.day)}</p>
      <p>Net worth {formatRupees(month.net_worth)}</p>
      <p className="text-muted">
        Own {formatRupees(month.owned)}, owe {formatRupees(month.owed)}
      </p>
    </div>
  )
}
