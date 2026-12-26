import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { useWidget } from '../features/dashboard/data'
import { chartSize, formatRupees, shortRupees } from '../lib/money'
import { monthName, periodAround, type Period } from '../lib/period'
import { Block } from './Block'

type Month = { month: string; earned: string; spent: string }

const series = [
  { key: 'earned', label: 'Earned', colour: 'var(--chart-earned)' },
  { key: 'spent', label: 'Spent', colour: 'var(--chart-spent)' },
] as const

type Props = { title: string; period: Period; onOpenMonth: (month: Period) => void }

export function MonthsWidget({ title, period, onOpenMonth }: Props) {
  const months = useWidget<{ months: Month[] }>('months', period)
  const open = (month: string) => onOpenMonth(periodAround('month', `${month}-01`))

  return (
    <Block title={title} query={months}>
      {(data) =>
        data.months.every((month) => month.earned === '0.00' && month.spent === '0.00') ? (
          <p className="mt-2">No income or spending in these months. Use the ← button above to see earlier ones.</p>
        ) : (
          <>
            <ul className="mt-3 flex gap-4 text-sm">
              {series.map((item) => (
                <li key={item.key} className="flex items-center gap-2">
                  <span className="size-3 rounded-sm" style={{ background: item.colour }} />
                  {item.label}
                </li>
              ))}
            </ul>
            <div className="mt-3 h-64" aria-hidden>
              <ResponsiveContainer>
                <BarChart
                  data={data.months.map((month) => ({ ...month, earnedSize: chartSize(month.earned), spentSize: chartSize(month.spent) }))}
                  barGap={2}
                  maxBarSize={24}
                  margin={{ top: 4, right: 0, bottom: 0, left: 0 }}
                  accessibilityLayer={false}
                  className="cursor-pointer"
                  onClick={({ activeLabel }) => activeLabel && open(String(activeLabel))}
                >
                  <CartesianGrid vertical={false} stroke="var(--line)" />
                  <XAxis dataKey="month" tickFormatter={monthName} tickLine={false} axisLine={{ stroke: 'var(--line)' }} tick={{ fill: 'var(--muted)', fontSize: 12 }} />
                  <YAxis width={52} tickFormatter={shortRupees} tickLine={false} axisLine={false} tick={{ fill: 'var(--muted)', fontSize: 12 }} />
                  <Tooltip cursor={{ fill: 'var(--selected)' }} content={({ active, payload }) => (active && payload?.[0] ? <Details month={payload[0].payload as Month} /> : null)} />
                  {series.map((item) => (
                    <Bar key={item.key} dataKey={`${item.key}Size`} fill={item.colour} radius={[4, 4, 0, 0]} isAnimationActive={false} />
                  ))}
                </BarChart>
              </ResponsiveContainer>
            </div>
            <details className="mt-3 text-sm">
              <summary className="cursor-pointer text-muted">Show the numbers</summary>
              <table className="mt-2 w-full text-left">
                <thead className="text-muted">
                  <tr className="border-b border-line">
                    <th className="py-2 font-medium">Month</th>
                    {series.map((item) => (
                      <th key={item.key} className="py-2 text-right font-medium">
                        {item.label}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {data.months.map((month) => (
                    <tr key={month.month} className="border-b border-line">
                      <td className="py-2">
                        <button type="button" className="underline underline-offset-4" onClick={() => open(month.month)}>
                          {monthName(month.month)}
                        </button>
                      </td>
                      <td className="py-2 text-right tabular-nums">{formatRupees(month.earned)}</td>
                      <td className="py-2 text-right tabular-nums">{formatRupees(month.spent)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </details>
          </>
        )
      }
    </Block>
  )
}

function Details({ month }: { month: Month }) {
  return (
    <div className="rounded-md border border-line bg-surface px-3 py-2 text-sm">
      <p className="font-medium">{monthName(month.month)}</p>
      {series.map((item) => (
        <p key={item.key} className="flex items-center gap-2 tabular-nums">
          <span className="size-2.5 rounded-sm" style={{ background: item.colour }} />
          {item.label} {formatRupees(month[item.key])}
        </p>
      ))}
    </div>
  )
}
