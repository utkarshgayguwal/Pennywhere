import { Link } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { PeriodBar } from '../../components/PeriodBar'
import { usePeriod } from '../../components/usePeriod'
import { formatRupees } from '../../lib/money'
import type { Period } from '../../lib/period'
import { flowName, periodFilters, useMoneyFlow, type Flow } from './data'
import { FlowChart } from './FlowChart'
import { SaveView } from './SaveView'

export function MoneyFlowReport() {
  const { range, period, show, changeRange, step } = usePeriod('month')
  const flow = useMoneyFlow(period)

  return (
    <>
      <PeriodBar range={range} period={period} onRange={changeRange} onStep={step} onDates={(next) => show('custom', next)} />
      <div className="mt-6 flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
        <p className="max-w-prose grow basis-80 text-sm text-muted">
          Where your money came from and where it went. Both sides are always equal. Moving money between your own accounts, or taking out cash, is left out.
        </p>
        <SaveView
          screen="money_flow"
          filters={periodFilters(range, period)}
          label="Save this report"
          note={range === 'custom' ? 'It keeps these dates.' : 'It opens with the current period each time. For fixed dates, choose Custom first.'}
        />
      </div>
      <ErrorMessage error={flow.error} />
      {flow.isPending && <p className="mt-6 text-muted">Loading…</p>}
      {flow.data && (
        <div className={flow.isPlaceholderData ? 'opacity-60' : ''}>
          {flow.data.total === '0.00' ? (
            <p className="mt-6">No money came in or went out in this period. Use the ← button above to see an earlier one.</p>
          ) : (
            <>
              <FlowChart flow={flow.data} />
              <div className="mt-8 grid items-start gap-10 md:grid-cols-2">
                <Side title="Came from" total={flow.data.total} flows={flow.data.in} period={period} />
                <Side title="Went to" total={flow.data.total} flows={flow.data.out} period={period} />
              </div>
            </>
          )}
        </div>
      )}
    </>
  )
}

function Side({ title, total, flows, period }: { title: string; total: string; flows: Flow[]; period: Period }) {
  return (
    <section>
      <h2 className="flex justify-between gap-4 border-b border-control pb-2 font-semibold">
        {title}
        <span className="tabular-nums">{formatRupees(total)}</span>
      </h2>
      <ul className="text-sm">
        {flows.map((flow) => (
          <li key={`${flow.kind} ${flow.id}`} className="flex justify-between gap-4 border-b border-line py-2">
            {flow.id === null ? (
              <span>
                {flowName(flow)}
                <span className="block text-muted">{flow.kind === 'kept' ? 'Still in your bank accounts, wallets or cash' : 'More went out than came in'}</span>
              </span>
            ) : (
              <Link to={`/transactions?${new URLSearchParams({ category_id: String(flow.id), ...period })}`} className="min-w-0 break-words underline underline-offset-4">
                {flowName(flow)}
              </Link>
            )}
            <span className="tabular-nums">{formatRupees(flow.amount)}</span>
          </li>
        ))}
      </ul>
    </section>
  )
}
