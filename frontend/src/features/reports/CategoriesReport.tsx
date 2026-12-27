import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { DownloadLink } from '../../components/DownloadLink'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { PeriodBar } from '../../components/PeriodBar'
import { usePeriod } from '../../components/usePeriod'
import { chartSize, formatRupees, shortRupees } from '../../lib/money'
import { monthName, periodAround } from '../../lib/period'
import type { CategoryKind } from '../settings/data'
import { categoryQuery, periodFilters, useCategoryReport, type CategoryReport } from './data'
import { SaveView } from './SaveView'

const kindNames: Record<CategoryKind, string> = { expense: 'Spending', income: 'Income', investment: 'Investments' }
const isKind = (text: string | null): text is CategoryKind => text !== null && text in kindNames

export function CategoriesReport() {
  const [params, setParams] = useSearchParams()
  const { range, period, show, changeRange, step } = usePeriod('half_year')
  const chosen = params.get('kind')
  const kind = isKind(chosen) ? chosen : 'expense'
  const report = useCategoryReport(period, kind)

  return (
    <>
      <PeriodBar range={range} period={period} onRange={changeRange} onStep={step} onDates={(next) => show('custom', next)} />
      <div className="mt-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
        <div className="w-full sm:w-56">
          <SelectField label="Show" value={kind} onChange={(event) => setParams({ range, ...period, kind: event.target.value })}>
            {Object.entries(kindNames).map(([value, name]) => (
              <option key={value} value={value}>
                {name}
              </option>
            ))}
          </SelectField>
        </div>
        <div className="flex flex-wrap gap-2">
          <DownloadLink href={`/api/reports/categories/export?${categoryQuery(period, kind)}`}>Download CSV</DownloadLink>
          <SaveView
            screen="categories"
            filters={{ ...periodFilters(range, period), kind }}
            label="Save this report"
            note={range === 'custom' ? 'It keeps these dates.' : 'It opens with the current period each time. For fixed dates, choose Custom first.'}
          />
        </div>
      </div>
      <div className="mt-6">
        <ErrorMessage error={report.error} />
        {report.isPending && <p className="text-muted">Loading…</p>}
        {report.data?.categories.length === 0 && <p>There is nothing to show for these months. Use the ← button above to see earlier ones.</p>}
        {report.data && report.data.categories.length > 0 && (
          <div className={report.isPlaceholderData ? 'opacity-60' : ''}>
            <Table report={report.data} />
          </div>
        )}
      </div>
    </>
  )
}

function Table({ report }: { report: CategoryReport }) {
  const [openId, setOpenId] = useState<number | null>(null)
  const open = report.categories.find((category) => category.id === openId)
  const nameButton = (id: number | null, name: string) => (
    <button type="button" aria-pressed={(open?.id ?? null) === id} className="text-left break-words underline-offset-4 hover:underline aria-pressed:text-accent" title="Show in the chart" onClick={() => setOpenId(id)}>
      {name}
    </button>
  )
  const amount = 'py-2 pl-4 text-right tabular-nums whitespace-nowrap'
  const first = 'sticky left-0 w-32 min-w-32 bg-page py-2 pr-4 sm:w-48 sm:min-w-48'

  return (
    <>
      <h2 className="font-semibold">{open?.name ?? 'All categories'}</h2>
      <MonthBars months={report.months} amounts={(open ?? report).amounts} />
      <div className="mt-6 overflow-x-auto overscroll-x-contain">
        <table className="w-full text-left text-sm">
          <thead className="text-muted">
            <tr className="border-b border-line">
              <th className={`${first} font-medium`}>Category</th>
              {report.months.map((month) => (
                <th key={month} className={`${amount} font-medium`}>
                  {monthName(month)}
                </th>
              ))}
              <th className={`${amount} font-medium`}>Total</th>
              <th className={`${amount} font-medium`}>A month</th>
            </tr>
          </thead>
          <tbody>
            {report.categories.map((category) => (
              <tr key={category.id} className="border-b border-line">
                <th scope="row" className={`${first} font-medium`}>
                  {nameButton(category.id, category.name)}
                </th>
                {category.amounts.map((text, index) => (
                  <td key={report.months[index]} className={amount}>
                    {text === '0.00' ? (
                      <span className="text-muted">–</span>
                    ) : (
                      <Link
                        to={`/transactions?${new URLSearchParams({ category_id: String(category.id), ...periodAround('month', `${report.months[index]}-01`) })}`}
                        className="underline-offset-4 hover:underline"
                        title="See the transactions"
                      >
                        {formatRupees(text)}
                      </Link>
                    )}
                  </td>
                ))}
                <td className={`${amount} font-medium`}>{formatRupees(category.total)}</td>
                <td className={amount}>{formatRupees(category.average)}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr className="font-semibold">
              <th scope="row" className={first}>
                {nameButton(null, 'All')}
              </th>
              {report.amounts.map((text, index) => (
                <td key={report.months[index]} className={amount}>
                  {formatRupees(text)}
                </td>
              ))}
              <td className={amount}>{formatRupees(report.total)}</td>
              <td className={amount}>{formatRupees(report.average)}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </>
  )
}

/** The table below has the same numbers. */
function MonthBars({ months, amounts }: { months: string[]; amounts: string[] }) {
  return (
    <div className="mt-3 h-48" aria-hidden>
      <ResponsiveContainer>
        <BarChart data={months.map((month, index) => ({ month, amount: amounts[index], size: chartSize(amounts[index]) }))} maxBarSize={24} margin={{ top: 4, right: 0, bottom: 0, left: 0 }} accessibilityLayer={false}>
          <CartesianGrid vertical={false} stroke="var(--line)" />
          <XAxis dataKey="month" tickFormatter={monthName} tickLine={false} axisLine={{ stroke: 'var(--line)' }} tick={{ fill: 'var(--muted)', fontSize: 12 }} />
          <YAxis width={52} tickFormatter={shortRupees} tickLine={false} axisLine={false} tick={{ fill: 'var(--muted)', fontSize: 12 }} />
          <Tooltip
            cursor={{ fill: 'var(--selected)' }}
            content={({ active, payload }) => {
              const bar = payload?.[0]?.payload as { month: string; amount: string } | undefined
              return active && bar ? (
                <p className="rounded-md border border-line bg-surface px-3 py-2 text-sm tabular-nums">
                  {monthName(bar.month)}: {formatRupees(bar.amount)}
                </p>
              ) : null
            }}
          />
          <Bar dataKey="size" fill="var(--accent)" radius={[4, 4, 0, 0]} isAnimationActive={false} />
        </BarChart>
      </ResponsiveContainer>
    </div>
  )
}
