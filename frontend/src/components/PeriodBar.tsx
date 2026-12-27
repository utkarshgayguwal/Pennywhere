import { useState } from 'react'
import { periodName, today, type Period } from '../lib/period'
import { Button } from './Button'
import { DateField } from './Field'
import type { Range } from './usePeriod'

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
      <div role="group" aria-label="Period" className="flex flex-wrap gap-2 max-sm:w-full max-sm:gap-1">
        {ranges.map((item) => (
          <Button
            key={item.range}
            look="secondary"
            aria-pressed={range === item.range}
            className={`max-sm:flex-auto max-sm:px-2 ${range === item.range ? 'bg-selected' : ''}`}
            onClick={() => onRange(item.range)}
          >
            {item.label}
          </Button>
        ))}
      </div>
      {range === 'custom' ? (
        <CustomDates period={period} onDates={onDates} />
      ) : (
        <PeriodSteps period={period} onStep={onStep} />
      )}
    </div>
  )
}

export function PeriodSteps({ period, onStep }: Pick<Props, 'period' | 'onStep'>) {
  return (
    <div className="flex items-center gap-2 max-sm:w-full max-sm:justify-between">
      <Button look="secondary" aria-label="Earlier" onClick={() => onStep(-1)}>
        ←
      </Button>
      <span role="status" className="text-center sm:min-w-44 font-medium">
        {periodName(period)}
      </span>
      <Button look="secondary" aria-label="Later" disabled={period.to >= today()} onClick={() => onStep(1)}>
        →
      </Button>
    </div>
  )
}

/** Keeps what is being typed. The two dates are not used until both are there and in order. */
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
    if (next.from >= '2000-01-01' && next.to >= next.from) onDates(next)
  }

  return (
    <div className="grid grid-cols-2 gap-3">
      <DateField label="From" value={typed.from} onChange={(from) => change({ ...typed, from })} />
      <DateField
        label="To"
        value={typed.to}
        error={typed.from && typed.to && typed.to < typed.from ? 'This is before the first date.' : undefined}
        onChange={(to) => change({ ...typed, to })}
      />
    </div>
  )
}
