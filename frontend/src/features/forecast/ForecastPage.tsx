import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { PageHeader } from '../../components/PageHeader'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { monthName, today } from '../../lib/period'
import { useForecast, type Forecast, type ForecastMonth, type Planned } from './data'
import { ForecastChart } from './ForecastChart'
import { PlannedDialog } from './PlannedDialog'
import { plannedText, problems, resultText } from './words'

export function ForecastPage() {
  const [ahead, setAhead] = useState(6)
  const forecast = useForecast(ahead)
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const edited = forecast.data?.planned.find((planned) => planned.id === editing)

  return (
    <>
      <PageHeader title="Forecast" note="What your bank accounts will probably hold in the coming months. It is an estimate from what is usual for you.">
        <Button onClick={() => setEditing('new')}>Add something planned</Button>
      </PageHeader>
      <div className="mt-6 max-w-4xl">
        <ErrorMessage error={forecast.error} />
        {forecast.isPending && <p className="text-muted">Loading…</p>}
        {forecast.data?.problem && (
          <p>
            {problems[forecast.data.problem]}{' '}
            <Link to="/imports" className="font-medium text-accent underline underline-offset-4">
              Import a statement
            </Link>
          </p>
        )}
        {forecast.data?.problem === null && (
          <div className={forecast.isPlaceholderData ? 'opacity-60' : ''}>
            <Result forecast={forecast.data} ahead={ahead} onAhead={setAhead} />
          </div>
        )}
        {forecast.data && <PlannedList planned={forecast.data.planned} onEdit={setEditing} />}
      </div>
      {(editing === 'new' || edited) && <PlannedDialog planned={edited ?? null} onClose={() => setEditing(null)} />}
    </>
  )
}

function Result({ forecast, ahead, onAhead }: { forecast: Forecast; ahead: number; onAhead: (months: number) => void }) {
  const { now, known_until, usual, past, months, runs_out } = forecast

  return (
    <>
      <div className="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
        <div className="grow basis-80">
          <p className={`text-lg font-semibold ${runs_out ? 'text-danger' : ''}`}>{resultText(months, runs_out)}</p>
          <p className="mt-1 text-sm text-muted">
            Your statements reach {known_until && formatDate(known_until)}. Your bank accounts then held {formatRupees(now)}.
          </p>
        </div>
        <div className="w-44 shrink-0">
          <SelectField label="Look ahead" value={ahead} onChange={(event) => onAhead(Number(event.target.value))}>
            {[3, 6, 12].map((count) => (
              <option key={count} value={count}>
                {count} months
              </option>
            ))}
          </SelectField>
        </div>
      </div>
      <ForecastChart past={past} months={months} />
      <table className="list-table mt-6 w-full table-fixed text-left text-sm tabular-nums">
        <thead>
          <tr className="border-b border-control">
            <th className="py-2 font-medium">Month</th>
            <th className="py-2 text-right font-medium">Comes in</th>
            <th className="py-2 text-right font-medium">Recurring payments</th>
            <th className="py-2 text-right font-medium">Other payments</th>
            <th className="py-2 text-right font-medium">At the end</th>
          </tr>
        </thead>
        <tbody>
          {months.map((month) => (
            <MonthRow key={month.month} month={month} />
          ))}
        </tbody>
      </table>
      {usual && (
        <p className="mt-4 text-sm text-muted">
          Usual for you is {formatRupees(usual.in)} coming in and {formatRupees(usual.other)} of other payments a month. That is the average of {monthsText(usual.months)}. Within a month your balance
          can be lower than at its end.
        </p>
      )}
    </>
  )
}

const monthsText = (months: string[]) => (months.length === 1 ? monthName(months[0]) : `${monthName(months[0])} to ${monthName(months[months.length - 1])}`)

function MonthRow({ month }: { month: ForecastMonth }) {
  const note = month.is_rest ? 'what is still to come' : month.month < today().slice(0, 7) ? 'not in your statements yet' : null

  return (
    <tr className="border-b border-line align-top">
      <th data-place="wide" className="py-3 font-normal max-md:font-medium">
        {monthName(month.month)}
        {note && <span className="block font-normal text-muted">{note}</span>}
        {month.planned.map((planned, index) => (
          <span key={index} className="block font-normal break-words text-muted">
            with {plannedText(planned)}
          </span>
        ))}
      </th>
      <td data-label="Comes in" className="py-3 text-right">{formatRupees(month.in)}</td>
      <td data-label="Recurring payments" className="py-3 text-right">{formatRupees(month.recurring)}</td>
      <td data-label="Other payments" className="py-3 text-right">{formatRupees(month.other)}</td>
      <td data-label="At the end" className={`py-3 text-right font-medium ${month.end.startsWith('-') ? 'text-danger' : ''}`}>{formatRupees(month.end)}</td>
    </tr>
  )
}

function PlannedList({ planned, onEdit }: { planned: Planned[]; onEdit: (id: number) => void }) {
  return (
    <section className="mt-10 max-w-3xl">
      <h2 className="text-lg font-semibold">Planned</h2>
      <p className="mt-1 text-sm text-muted">Things the app can’t know, such as a bonus, a big purchase or a raise. They count only here.</p>
      {planned.length === 0 && <p className="mt-3 text-sm">Nothing planned.</p>}
      <ul className="mt-3 text-sm">
        {planned.map((item) => (
          <li key={item.id} className="flex items-center gap-4 border-b border-line py-2">
            <span className="min-w-0 flex-1 break-words">
              {item.name}
              <span className="block text-muted">
                {item.is_monthly ? `Every month from ${monthName(item.month)}` : monthName(item.month)}
                {item.is_over && '. This month is over, so it no longer counts'}
              </span>
            </span>
            <span className="tabular-nums">
              {item.direction === 'in' ? '+' : '−'} {formatRupees(item.amount)}
            </span>
            <Button look="quiet" aria-label={`Edit ${item.name}`} onClick={() => onEdit(item.id)}>
              Edit
            </Button>
          </li>
        ))}
      </ul>
    </section>
  )
}
