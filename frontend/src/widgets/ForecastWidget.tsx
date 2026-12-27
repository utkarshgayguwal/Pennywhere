import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import type { Problem } from '../features/forecast/data'
import { problems, resultText } from '../features/forecast/words'
import { formatRupees } from '../lib/money'
import { monthName, type Period } from '../lib/period'
import { Block } from './Block'

type Data = { problem: Problem | null; now: string; runs_out: string | null; months: { month: string; end: string }[] }

export function ForecastWidget({ title, period }: { title: string; period: Period }) {
  const forecast = useWidget<Data>('forecast', period)

  return (
    <Block title={title} query={forecast}>
      {({ problem, runs_out, months }) => (
        <>
          {problem ? (
            <p className="mt-2">{problems[problem]}</p>
          ) : (
            <>
              <p className={`mt-2 font-medium ${runs_out ? 'text-danger' : ''}`}>{resultText(months, runs_out)}</p>
              <p className="mt-1 text-sm text-muted">From today on, whatever period you chose</p>
              <ul className="mt-3 text-sm">
                {months.map(({ month, end }) => (
                  <li key={month} className="flex justify-between gap-4 border-b border-line py-2 tabular-nums">
                    <span>End of {monthName(month)}</span>
                    <span className={end.startsWith('-') ? 'text-danger' : ''}>{formatRupees(end)}</span>
                  </li>
                ))}
              </ul>
            </>
          )}
          <Link to="/forecast" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            See the forecast
          </Link>
        </>
      )}
    </Block>
  )
}
