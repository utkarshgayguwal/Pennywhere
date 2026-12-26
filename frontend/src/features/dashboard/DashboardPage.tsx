import { lazy, Suspense, type ReactNode } from 'react'
import { Link, useSearchParams } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { periodAround, today, type DateRange, type Period } from '../../lib/period'
import { NeedsReviewWidget } from '../../widgets/NeedsReviewWidget'
import { TotalWidget } from '../../widgets/TotalWidget'
import { useImports } from '../imports/data'
import { useDashboard, useSaveDashboard, type WidgetSize, type WidgetType } from './data'
import { PeriodBar, type Range } from './PeriodBar'

// Only the blocks with a chart need the chart library, so it loads with them.
const MonthsWidget = lazy(() => import('../../widgets/MonthsWidget').then((file) => ({ default: file.MonthsWidget })))
const CategoriesWidget = lazy(() => import('../../widgets/CategoriesWidget').then((file) => ({ default: file.CategoriesWidget })))

export const widgetTitles: Record<WidgetType, string> = {
  spent: 'Spent',
  earned: 'Earned',
  invested: 'Invested',
  months: 'Income and spending by month',
  categories: 'Spending by category',
  needs_review: 'Needs review',
}

const widths: Record<WidgetSize, string> = { small: 'col-span-2', medium: 'col-span-3', large: 'col-span-6' }
const isRange = (text: string | null): text is Range => ['month', 'quarter', 'half_year', 'year', 'custom'].includes(text ?? '')

export function DashboardPage() {
  const dashboard = useDashboard()
  const save = useSaveDashboard()
  const imports = useImports(1)
  const [params, setParams] = useSearchParams()

  if (dashboard.isPending) return <p className="text-muted">Loading…</p>
  if (dashboard.isError) return <ErrorMessage error={dashboard.error} />

  // The address holds the period, so that coming back from a list of transactions shows the same one.
  const chosen = params.get('range')
  const range: Range = isRange(chosen) ? chosen : dashboard.data.date_range
  const [from, to] = [params.get('from'), params.get('to')]
  const period: Period = from && to ? { from, to } : periodAround(range === 'custom' ? 'month' : range, today())

  const show = (nextRange: Range, next: Period) => setParams({ range: nextRange, ...next })

  function changeRange(next: Range) {
    if (next === 'custom') return show('custom', period)
    // Stay near what is on screen, but never beyond today.
    show(next, periodAround(next, period.to < today() ? period.to : today()))
    save.mutate({ date_range: next as DateRange })
  }

  const isEmpty = imports.isSuccess && !imports.data.items.some((item) => item.status === 'confirmed')

  return (
    <>
      <h1 className="text-2xl font-semibold">Dashboard</h1>
      <div className="mt-6">
        <PeriodBar range={range} period={period} onRange={changeRange} onPeriod={(next) => show(range, next)} />
      </div>
      <ErrorMessage error={save.error} />
      {isEmpty && (
        <p className="mt-6">
          Your numbers appear here after you{' '}
          <Link to="/imports" className="font-medium text-accent underline underline-offset-4">
            import a statement
          </Link>{' '}
          and add it to your ledger.
        </p>
      )}
      <div className="mt-6 grid grid-cols-6 gap-4">
        {dashboard.data.widgets.map((widget) => (
          <div key={widget.type} className={widths[widget.size]}>
            <Suspense fallback={<p className="text-muted">Loading…</p>}>{content(widget.type, period, (month) => show('month', month))}</Suspense>
          </div>
        ))}
      </div>
    </>
  )
}

function content(type: WidgetType, period: Period, openMonth: (month: Period) => void): ReactNode {
  switch (type) {
    case 'spent':
    case 'earned':
    case 'invested':
      return <TotalWidget type={type} title={widgetTitles[type]} period={period} />
    case 'months':
      return <MonthsWidget title={widgetTitles[type]} period={period} onOpenMonth={openMonth} />
    case 'categories':
      return <CategoriesWidget title={widgetTitles[type]} period={period} />
    case 'needs_review':
      return <NeedsReviewWidget period={period} />
  }
}
