import { lazy, Suspense, useState, type ReactNode } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { periodAround, shiftPeriod, today, type DateRange, type Period } from '../../lib/period'
import { FixedOutflowWidget } from '../../widgets/FixedOutflowWidget'
import { FreeToSpendWidget } from '../../widgets/FreeToSpendWidget'
import { MoneyStoryWidget } from '../../widgets/MoneyStoryWidget'
import { NeedsReviewWidget } from '../../widgets/NeedsReviewWidget'
import { TotalWidget } from '../../widgets/TotalWidget'
import { widgetTitles, widgetWidths } from '../../widgets/titles'
import { useImports } from '../imports/data'
import { useDashboard, useSaveDashboard, type WidgetType } from './data'
import { LayoutEditor } from './LayoutEditor'
import { PeriodBar, type Range } from './PeriodBar'

// Only the blocks with a chart need the chart library, so it loads with them.
const MonthsWidget = lazy(() => import('../../widgets/MonthsWidget').then((file) => ({ default: file.MonthsWidget })))
const CategoriesWidget = lazy(() => import('../../widgets/CategoriesWidget').then((file) => ({ default: file.CategoriesWidget })))

const isRange = (text: string | null): text is Range => ['month', 'quarter', 'half_year', 'year', 'custom'].includes(text ?? '')

export function DashboardPage() {
  const dashboard = useDashboard()
  const save = useSaveDashboard()
  const imports = useImports(1)
  const [isEditing, setIsEditing] = useState(false)
  const [params, setParams] = useSearchParams()

  if (dashboard.isPending) return <p className="text-muted">Loading…</p>
  if (dashboard.isError) return <ErrorMessage error={dashboard.error} />

  // The address holds the period, so that coming back from a list of transactions shows the same one.
  const chosen = params.get('range')
  const range: Range = isRange(chosen) ? chosen : dashboard.data.date_range
  const periodIn = (address: URLSearchParams): Period => {
    const [from, to] = [address.get('from'), address.get('to')]
    return from && to ? { from, to } : periodAround(range === 'custom' ? 'month' : range, today())
  }
  const period = periodIn(params)
  // The address changes a moment before the screen does. Quick clicks must build on each other, so they start from the address.
  const latest = () => periodIn(new URLSearchParams(window.location.search))

  const show = (nextRange: Range, next: Period) => setParams({ range: nextRange, ...next })

  function changeRange(next: Range) {
    const { to } = latest()
    if (next === 'custom') return show('custom', latest())
    // Stay near what is on screen, but never beyond today.
    show(next, periodAround(next, to < today() ? to : today()))
    save.mutate({ date_range: next as DateRange })
  }

  if (isEditing)
    return (
      <>
        <h1 className="text-2xl font-semibold">Edit dashboard layout</h1>
        <LayoutEditor widgets={dashboard.data.widgets} onClose={() => setIsEditing(false)} />
      </>
    )

  const isEmpty = imports.isSuccess && !imports.data.items.some((item) => item.status === 'confirmed')

  return (
    <>
      <div className="flex items-center justify-between gap-4">
        <h1 className="text-2xl font-semibold">Dashboard</h1>
        <Button look="secondary" onClick={() => setIsEditing(true)}>
          Edit layout
        </Button>
      </div>
      <div className="mt-6">
        <PeriodBar range={range} period={period} onRange={changeRange} onStep={(steps) => range !== 'custom' && show(range, shiftPeriod(range, latest(), steps))} onDates={(next) => show('custom', next)} />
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
      {dashboard.data.widgets.length === 0 && <p className="mt-6">Your dashboard has no blocks. Choose “Edit layout” to add some.</p>}
      <div className="mt-6 grid grid-cols-6 gap-4">
        {dashboard.data.widgets.map((widget) => (
          <div key={widget.type} className={widgetWidths[widget.size]}>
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
    case 'free_to_spend':
      return <FreeToSpendWidget title={widgetTitles[type]} period={period} />
    case 'fixed_outflow':
      return <FixedOutflowWidget title={widgetTitles[type]} period={period} />
    case 'money_story':
      return <MoneyStoryWidget title={widgetTitles[type]} period={period} />
    case 'months':
      return <MonthsWidget title={widgetTitles[type]} period={period} onOpenMonth={openMonth} />
    case 'categories':
      return <CategoriesWidget title={widgetTitles[type]} period={period} />
    case 'needs_review':
      return <NeedsReviewWidget period={period} />
  }
}
