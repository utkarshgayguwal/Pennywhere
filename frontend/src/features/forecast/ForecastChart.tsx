import { CartesianGrid, Line, LineChart, ReferenceLine, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { chartPoint, formatRupees, shortRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import type { Forecast } from './data'

type Point = { month: string; end: string; known?: number; expected?: number }

const shared = { stroke: 'var(--accent)', strokeWidth: 2, isAnimationActive: false } as const
const dot = { r: 4, fill: 'var(--accent)', stroke: 'var(--page)', strokeWidth: 2 }

/** The table below it holds the same numbers. */
export function ForecastChart({ past, months }: Pick<Forecast, 'past' | 'months'>) {
  const points: Point[] = [
    // The last known month is in both lines, so that they meet.
    ...past.map(({ month, end }, index) => ({ month, end, known: chartPoint(end), expected: index === past.length - 1 ? chartPoint(end) : undefined })),
    ...months.map(({ month, end }) => ({ month, end, expected: chartPoint(end) })),
  ]
  const isBelow = points.some((point) => point.end.startsWith('-'))

  return (
    <div aria-hidden>
      <ul className="mt-6 flex gap-6 text-sm">
        <Key label="From your statements" />
        <Key label="Expected" dashes="5 4" />
      </ul>
      <div className="mt-3 h-64">
        <ResponsiveContainer>
          <LineChart data={points} margin={{ top: 8, right: 12, bottom: 0, left: 0 }} accessibilityLayer={false}>
            <CartesianGrid vertical={false} stroke="var(--line)" />
            <XAxis dataKey="month" tickFormatter={monthName} tickLine={false} axisLine={{ stroke: 'var(--line)' }} tick={{ fill: 'var(--muted)', fontSize: 12 }} minTickGap={24} />
            <YAxis width={60} domain={[isBelow ? 'auto' : 0, 'auto']} tickFormatter={shortRupees} tickLine={false} axisLine={false} tick={{ fill: 'var(--muted)', fontSize: 12 }} />
            <ReferenceLine y={0} stroke="var(--control)" />
            <Tooltip cursor={{ stroke: 'var(--control)' }} content={({ active, payload }) => (active && payload?.[0] ? <Details point={payload[0].payload as Point} /> : null)} />
            <Line {...shared} dataKey="expected" strokeDasharray="5 4" dot={{ ...dot, strokeDasharray: '0' }} activeDot={{ ...dot, r: 5 }} />
            <Line {...shared} dataKey="known" dot={dot} activeDot={{ ...dot, r: 5 }} />
          </LineChart>
        </ResponsiveContainer>
      </div>
    </div>
  )
}

function Key({ label, dashes }: { label: string; dashes?: string }) {
  return (
    <li className="flex items-center gap-2">
      <svg className="h-2 w-6" viewBox="0 0 24 8">
        <path d="M0 4h24" stroke="var(--accent)" strokeWidth="2" strokeDasharray={dashes} />
      </svg>
      {label}
    </li>
  )
}

function Details({ point }: { point: Point }) {
  return (
    <div className="rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums">
      <p className="font-medium">End of {monthName(point.month)}</p>
      <p>
        {point.known === undefined && 'About '}
        {formatRupees(point.end)}
      </p>
    </div>
  )
}
