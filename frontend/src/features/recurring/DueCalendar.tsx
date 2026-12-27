import { useState } from 'react'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { formatRupees } from '../../lib/money'
import { dayName, periodAround, periodName, shiftPeriod, today, weeksOf } from '../../lib/period'
import { useCalendar, type CalendarEntry } from './data'

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']

export function DueCalendar() {
  const [month, setMonth] = useState(() => periodAround('month', today()))
  const calendar = useCalendar(month)

  return (
    <section className="mt-10">
      <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <h2 className="text-lg font-semibold">Calendar</h2>
        <div className="flex items-center gap-2">
          <Button look="secondary" aria-label="Month before" onClick={() => setMonth((shown) => shiftPeriod('month', shown, -1))}>
            ←
          </Button>
          <span role="status" className="min-w-24 text-center font-medium">
            {periodName(month)}
          </span>
          <Button look="secondary" aria-label="Month after" onClick={() => setMonth((shown) => shiftPeriod('month', shown, 1))}>
            →
          </Button>
        </div>
      </div>
      <ErrorMessage error={calendar.error} />
      <DueList entries={calendar.data ?? []} />
      <table className="mt-4 hidden w-full table-fixed border-collapse text-left text-sm md:table" aria-busy={calendar.isPending}>
        <thead className="text-muted">
          <tr>
            {weekdays.map((day) => (
              <th key={day} className="pb-2 font-medium">
                {day}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {weeksOf(month).map((week, index) => (
            <tr key={index}>
              {week.map((date, day) => (
                <td key={day} className={`h-20 border border-line p-2 align-top ${date === today() ? 'bg-selected' : date ? 'bg-surface' : ''}`}>
                  {date && <span className="text-muted">{Number(date.slice(8))}</span>}
                  {(calendar.data ?? [])
                    .filter((entry) => entry.date === date)
                    .map((entry, position) => (
                      <p key={position} className="mt-1">
                        <span className="block truncate font-medium" title={entry.name}>
                          {entry.name}
                        </span>
                        <span className="block tabular-nums">{formatRupees(entry.amount)}</span>
                        <span className="block text-muted">{entry.is_paid ? 'Paid' : 'Due'}</span>
                      </p>
                    ))}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  )
}

/** The days of a phone's calendar would be too small for a name and an amount, so there it is a list of the days with a payment. */
function DueList({ entries }: { entries: CalendarEntry[] }) {
  if (entries.length === 0) return <p className="mt-3 text-sm text-muted md:hidden">Nothing is due in this month.</p>

  return (
    <ul className="mt-2 text-sm md:hidden">
      {entries
        .toSorted((a, b) => a.date.localeCompare(b.date))
        .map((entry, index) => (
          <li key={index} className={`flex justify-between gap-4 border-b border-line py-3 ${entry.date === today() ? 'bg-selected' : ''}`}>
            <span className="min-w-0 break-words">
              <span className="font-medium">{entry.name}</span>
              <span className="block text-muted">{dayName(entry.date)}</span>
            </span>
            <span className="shrink-0 text-right tabular-nums">
              {formatRupees(entry.amount)}
              <span className="block text-muted">{entry.is_paid ? 'Paid' : 'Due'}</span>
            </span>
          </li>
        ))}
    </ul>
  )
}
