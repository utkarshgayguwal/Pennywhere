import { useState } from 'react'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { periodName, today, type DateRange, type Period } from '../../lib/period'

export type Range = DateRange | 'custom'

const ranges: { range: Range; label: string }[] = [
  { range: 'month', label: 'Month' },
  { range: 'quarter', label: 'Quarter' },
  { range: 'half_year', label: '6 months' },
  { range: 'year', label: 'Year' },
  { range: 'custom', label: 'Custom' },
]

type Props = { range: Range; period: Period; onRange: (range: Range) => void; onStep: (steps: number) => void; onDates: (period: Period) => void }

export function PeriodBar({ range, period, onRange, onStep, onDates }: Props) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-4">
      <div role="group" aria-label="Period" className="flex flex-wrap gap-2">
        {ranges.map((item) => (
          <Button
            key={item.range}
            look="secondary"
            aria-pressed={range === item.range}
            className={range === item.range ? 'bg-selected' : ''}
            onClick={() => onRange(item.range)}
          >
            {item.label}
          </Button>
        ))}
      </div>
      {range === 'custom' ? (
        <CustomDates period={period} onDates={onDates} />
      ) : (
        <div className="flex items-center gap-2">
          <Button look="secondary" aria-label="Earlier" onClick={() => onStep(-1)}>
            ←
          </Button>
          <span role="status" className="min-w-44 text-center font-medium">
            {periodName(period)}
          </span>
          <Button look="secondary" aria-label="Later" disabled={period.to >= today()} onClick={() => onStep(1)}>
            →
          </Button>
        </div>
      )}
    </div>
  )
}

/** Keeps what is being typed. A half-typed date is empty or has a year such as 0002, and is not used until it is complete. */
function CustomDates({ period, onDates }: { period: Period; onDates: (period: Period) => void }) {
  const [typed, setTyped] = useState(period)
  const [shown, setShown] = useState(period)

  // The period also changes from outside, such as with the browser's Back button.
  if (shown.from !== period.from || shown.to !== period.to) {
    setShown(period)
    setTyped(period)
  }

  function change(next: Period) {
    setTyped(next)
    if (next.from >= '2000-01-01' && next.to >= next.from && next.to <= '2099-12-31') onDates(next)
  }

  return (
    <div className="flex gap-3">
      <TextField label="From" type="date" value={typed.from} onChange={(event) => change({ ...typed, from: event.target.value })} />
      <TextField
        label="To"
        type="date"
        value={typed.to}
        error={typed.from && typed.to && typed.to < typed.from ? 'This is before the first date.' : undefined}
        onChange={(event) => change({ ...typed, to: event.target.value })}
      />
    </div>
  )
}
