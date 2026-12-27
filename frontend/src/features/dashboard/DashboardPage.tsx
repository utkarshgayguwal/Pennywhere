import { lazy, Suspense, useState, type ReactNode } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { PeriodBar } from '../../components/PeriodBar'
import { usePeriod } from '../../components/usePeriod'
import type { Period } from '../../lib/period'
import { AlertsWidget } from '../../widgets/AlertsWidget'
import { NetWorthWidget } from '../../widgets/NetWorthWidget'
import { PeopleWidget } from '../../widgets/PeopleWidget'
import { BudgetsWidget } from '../../widgets/BudgetsWidget'
import { FixedOutflowWidget } from '../../widgets/FixedOutflowWidget'
import { ForecastWidget } from '../../widgets/ForecastWidget'
import { FreeToSpendWidget } from '../../widgets/FreeToSpendWidget'
import { GoalsWidget } from '../../widgets/GoalsWidget'
import { LoansWidget } from '../../widgets/LoansWidget'
import { MoneyStoryWidget } from '../../widgets/MoneyStoryWidget'
import { NeedsReviewWidget } from '../../widgets/NeedsReviewWidget'
import { TotalWidget } from '../../widgets/TotalWidget'
import { widgetTitles, widgetWidths } from '../../widgets/titles'
import { useImports } from '../imports/data'
import { useDashboard, useSaveDashboard, type WidgetType } from './data'
import { LayoutEditor } from './LayoutEditor'

// Only the blocks with a chart need the chart library, so it loads with them.
const MonthsWidget = lazy(() => import('../../widgets/MonthsWidget').then((file) => ({ default: file.MonthsWidget })))
const CategoriesWidget = lazy(() => import('../../widgets/CategoriesWidget').then((file) => ({ default: file.CategoriesWidget })))

export function DashboardPage() {
  const dashboard = useDashboard()
  const save = useSaveDashboard()
  const imports = useImports(1)
  const [isEditing, setIsEditing] = useState(false)
  const { range, period, show, changeRange, step } = usePeriod(dashboard.data?.date_range ?? 'month')

  if (dashboard.isPending) return <p className="text-muted">Loading…</p>
  if (dashboard.isError) return <ErrorMessage error={dashboard.error} />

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
        <PeriodBar
          range={range}
          period={period}
          onRange={(next) => {
            changeRange(next)
            if (next !== 'custom') save.mutate({ date_range: next })
          }}
          onStep={step}
          onDates={(next) => show('custom', next)}
        />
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
      <div className="mt-6 grid gap-4 md:grid-cols-6">
        {dashboard.data.widgets.map((widget) => (
          <div key={widget.type} className={`min-w-0 ${widgetWidths[widget.size]}`}>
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
    case 'budgets':
      return <BudgetsWidget title={widgetTitles[type]} period={period} />
    case 'goals':
      return <GoalsWidget title={widgetTitles[type]} period={period} />
    case 'net_worth':
      return <NetWorthWidget title={widgetTitles[type]} period={period} />
    case 'loans':
      return <LoansWidget title={widgetTitles[type]} period={period} />
    case 'people':
      return <PeopleWidget title={widgetTitles[type]} period={period} />
    case 'forecast':
      return <ForecastWidget title={widgetTitles[type]} period={period} />
    case 'alerts':
      return <AlertsWidget title={widgetTitles[type]} period={period} />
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
