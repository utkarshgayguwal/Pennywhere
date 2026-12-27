import { durationText } from '../loan'
import { gapAt, loan, loanWith, mostExtra, payments, rupees } from '../sample'

/** Takes a payment out of the statement on the stage. */
export function GapChoice({ value, onChange }: { value: number; onChange: (place: number) => void }) {
  const found = gapAt(value)
  return (
    <div className="mt-4">
      <div role="group" aria-label="Payment to take out" className="flex flex-wrap gap-2">
        {/* The first and the last row can't be proven this way. */}
        {payments.slice(1, -1).map(({ id, name }, index) => (
          <button
            key={id}
            type="button"
            aria-pressed={value === index + 1}
            className="min-h-11 rounded-full border border-control px-4 text-base font-semibold lg:px-5 lg:text-lg transition-[scale,background-color] duration-150 hover:bg-selected active:scale-97 aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-accent-ink motion-reduce:transition-none"
            onClick={() => onChange(index + 1)}
          >
            {name}
          </button>
        ))}
      </div>
      <p role="status" className="sr-only">
        {rupees(-found.missing)} is missing before {found.name}
      </p>
    </div>
  )
}

/** Pays more on the loan on the stage. */
export function ExtraChoice({ value, onChange }: { value: number; onChange: (extra: number) => void }) {
  const extra = loanWith(value)
  const saved = rupees((loan.interest - extra.interest + 50n) / 100n)
  return (
    <div className="mt-4 max-w-[34rem]">
      <label className="block">
        <span className="flex landing-text justify-between gap-4 font-medium">
          Extra each month
          <span className="tabular-nums">{rupees(value)}</span>
        </span>
        <input type="range" min={0} max={mostExtra} step={1000} value={value} aria-valuetext={rupees(value)} onChange={(event) => onChange(event.target.valueAsNumber)} />
      </label>
      <p role="status" className="landing-text font-medium text-pretty">
        {value === 0 ? `Paid off after ${durationText(loan.months)}.` : `${durationText(loan.months - extra.months)} sooner, with ${saved} less interest.`}{' '}
        <span className="font-normal text-muted">An estimate, not advice.</span>
      </p>
    </div>
  )
}
