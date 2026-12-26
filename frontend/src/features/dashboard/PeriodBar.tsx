import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { periodName, shiftPeriod, today, type DateRange, type Period } from '../../lib/period'

export type Range = DateRange | 'custom'

const ranges: { range: Range; label: string }[] = [
  { range: 'month', label: 'Month' },
  { range: 'quarter', label: 'Quarter' },
  { range: 'half_year', label: '6 months' },
  { range: 'year', label: 'Year' },
  { range: 'custom', label: 'Custom' },
]

type Props = { range: Range; period: Period; onRange: (range: Range) => void; onPeriod: (period: Period) => void }

export function PeriodBar({ range, period, onRange, onPeriod }: Props) {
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
        <div className="flex gap-3">
          <TextField label="From" type="date" value={period.from} max={period.to} onChange={(event) => change({ ...period, from: event.target.value })} />
          <TextField label="To" type="date" value={period.to} min={period.from} onChange={(event) => change({ ...period, to: event.target.value })} />
        </div>
      ) : (
        <div className="flex items-center gap-2">
          <Button look="secondary" aria-label="Earlier" onClick={() => onPeriod(shiftPeriod(range, period, -1))}>
            ←
          </Button>
          <span role="status" className="min-w-44 text-center font-medium">
            {periodName(period)}
          </span>
          <Button look="secondary" aria-label="Later" disabled={period.to >= today()} onClick={() => onPeriod(shiftPeriod(range, period, 1))}>
            →
          </Button>
        </div>
      )}
    </div>
  )

  // A date that is still being typed is empty, has a year such as 0002, or lies on the wrong side of the other one.
  function change(next: Period) {
    if (next.from >= '2000-01-01' && next.to >= next.from && next.to <= '2099-12-31') onPeriod(next)
  }
}
