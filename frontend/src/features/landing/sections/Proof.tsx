import { useState } from 'react'
import { proof } from '../content'
import { ScrollTrigger, useMotion, wideAndMoves } from '../motion'
import { wrap } from '../parts'
import { rupees } from '../sample'
import { checkRows, type CheckedRow } from '../statement'

const positive = (amount: bigint) => (amount < 0n ? -amount : amount)
const signed = (amount: bigint) => `${amount < 0n ? '−' : '+'}${rupees(positive(amount))}`
const nameOf = (id: string) => proof.payments.find((payment) => payment.id === id)?.name ?? ''

/** The part to remember. On a laptop the page waits here while each balance is checked; anyone can then take a payment out. */
export function Proof() {
  const [takenOut, setTakenOut] = useState<string | null>('recharge')
  const [checked, setChecked] = useState(proof.payments.length)

  const root = useMotion<HTMLElement>((section) => {
    const steps = proof.payments.length
    setChecked(0)
    ScrollTrigger.create({
      trigger: section,
      start: 'top top',
      end: '+=110%',
      pin: true,
      onUpdate: ({ progress }) => setChecked(Math.min(steps, Math.floor(progress * (steps + 1)))),
      onLeave: () => setChecked(steps),
    })
    return () => setChecked(steps)
  }, wideAndMoves)

  const rows = checkRows(proof.start, proof.payments, takenOut)
  const found = rows.findIndex((row) => row.missing !== 0n)

  return (
    <section ref={root} id="proof" className="bg-(--deep) text-white">
      <div className={`${wrap} grid items-center gap-x-16 gap-y-10 py-20 lg:min-h-dvh lg:grid-cols-[1fr_1.25fr] lg:py-24`}>
        <div>
          <h2 className="landing-title text-[clamp(2.5rem,6vw,4.75rem)]">{proof.title}</h2>
          <p className="mt-5 max-w-[42ch] text-xl text-(--deep-muted)">{proof.text}</p>
          <fieldset className="mt-8">
            <legend className="font-semibold">Take a payment out</legend>
            <div className="mt-3 flex flex-wrap gap-2">
              {[null, ...proof.canTakeOut].map((id) => (
                <button
                  key={id ?? 'none'}
                  type="button"
                  aria-pressed={takenOut === id}
                  className="min-h-11 rounded-md border border-(--deep-line) px-4 text-base font-medium transition-[scale,background-color] duration-150 hover:bg-(--deep-line) active:scale-97 aria-pressed:border-(--deep-bright) aria-pressed:bg-(--deep-bright) aria-pressed:text-[#0d1f18]"
                  onClick={() => {
                    setTakenOut(id)
                    setChecked(proof.payments.length)
                  }}
                >
                  {id ? nameOf(id) : 'None'}
                </button>
              ))}
            </div>
          </fieldset>
        </div>

        <div>
          <table className="w-full rounded-xl bg-surface text-left text-base text-ink tabular-nums sm:text-lg">
            <thead className="text-base text-muted">
              <tr>
                <th className="py-3 pl-4 font-normal sm:pl-6">Payment</th>
                <th className="py-3 pl-2 text-right font-normal">Amount</th>
                <th className="py-3 pr-4 pl-2 text-right font-normal sm:pr-2">
                  <span className="sm:hidden">Balance</span>
                  <span className="hidden sm:inline">Bank’s balance</span>
                </th>
                <th className="hidden py-3 pr-6 pl-2 text-right font-normal sm:table-cell">Should be</th>
              </tr>
            </thead>
            <tbody>
              <tr className="border-t border-line">
                <td className="py-3 pl-4 sm:pl-6">Start</td>
                <td />
                <td className="py-3 pr-4 pl-2 text-right sm:pr-2">{rupees(proof.start)}</td>
                <td className="hidden sm:table-cell" />
              </tr>
              {rows.map((row, index) => (
                <Row key={row.id} row={row} isChecked={index < checked} />
              ))}
            </tbody>
          </table>
          <p role="status" className="mt-4 min-h-7 text-lg font-semibold">
            {found === -1
              ? checked >= rows.length && 'Every balance fits. No row in between is missing.'
              : checked > found && `${rupees(positive(rows[found].missing))} is missing between ${rows[found - 1]?.name} and ${rows[found].name}.`}
          </p>
          <p className="mt-2 max-w-[60ch] text-base text-(--deep-muted)">{proof.limit}</p>
        </div>
      </div>
    </section>
  )
}

function Row({ row, isChecked }: { row: CheckedRow; isChecked: boolean }) {
  const fits = row.missing === 0n
  const isWrong = isChecked && !fits

  return (
    <tr className={`landing-glide border-t border-line ${isWrong ? 'bg-danger/12 font-semibold' : ''}`}>
      <td className="py-3 pl-4 sm:pl-6">
        <span className="flex items-center gap-2.5">
          <Mark state={isChecked ? (fits ? 'fits' : 'wrong') : 'waiting'} />
          {row.name}
        </span>
      </td>
      <td className="py-3 pl-2 text-right">{signed(row.amount)}</td>
      <td className="py-3 pr-4 pl-2 text-right sm:pr-2">
        {rupees(row.printed)}
        {isWrong && <span className="block text-sm font-normal text-danger sm:hidden">should be {rupees(row.expected)}</span>}
      </td>
      <td className={`landing-glide hidden py-3 pr-6 pl-2 text-right sm:table-cell ${isChecked ? '' : 'opacity-0'} ${isWrong ? 'text-danger' : 'text-muted'}`}>{rupees(row.expected)}</td>
    </tr>
  )
}

const marks = { waiting: '', fits: 'm6.5 12.5 3.5 3.5 7.5-8', wrong: 'M12 7v6m0 3.5v.01' }

function Mark({ state }: { state: keyof typeof marks }) {
  return (
    <svg
      viewBox="0 0 24 24"
      className={`landing-glide size-6 shrink-0 ${state === 'wrong' ? 'scale-115 text-danger' : 'text-accent'}`}
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      role="img"
      aria-label={{ waiting: 'Not checked yet', fits: 'Fits', wrong: 'Does not fit' }[state]}
    >
      <circle cx="12" cy="12" r="10" className={state === 'waiting' ? 'text-line' : ''} stroke="currentColor" />
      <path d={marks[state]} />
    </svg>
  )
}
