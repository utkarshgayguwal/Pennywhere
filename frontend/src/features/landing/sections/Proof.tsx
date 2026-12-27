import { useState } from 'react'
import { proof } from '../content'
import { gsap, useMotion } from '../motion'
import { wrap } from '../parts'
import { rupees } from '../sample'
import { checkRows, type CheckedRow } from '../statement'

const positive = (amount: bigint) => (amount < 0n ? -amount : amount)
const signed = (amount: bigint) => `${amount < 0n ? '−' : '+'}${rupees(positive(amount))}`
const nameOf = (id: string) => proof.payments.find((payment) => payment.id === id)?.name ?? ''

/** The part to remember. The balances are checked one by one when it comes into view; anyone can then take a payment out. */
export function Proof() {
  const [takenOut, setTakenOut] = useState<string | null>('recharge')
  const [checked, setChecked] = useState(proof.payments.length)

  const root = useMotion<HTMLElement>((section) => {
    const steps = proof.payments.length
    setChecked(0)
    const timeline = gsap.timeline({ scrollTrigger: { trigger: section.querySelector('table'), start: 'top 70%', once: true } })
    for (let step = 1; step <= steps; step++) timeline.call(() => setChecked((done) => Math.max(done, step)), [], 0.3 + step * 0.4)
    timeline.from(section.querySelector('[data-paper]'), { y: 80, rotation: 4, duration: 1, ease: 'expo.out' }, 0)
    return () => setChecked(steps)
  })

  const rows = checkRows(proof.start, proof.payments, takenOut)
  const found = rows.findIndex((row) => row.missing !== 0n)

  return (
    <section ref={root} id="proof" className="on-copper overflow-clip">
      <div className={`${wrap} grid items-center gap-x-[6vw] gap-y-10 py-20 lg:min-h-dvh lg:grid-cols-[1fr_1.15fr] lg:pt-24 lg:pb-12`}>
        <div>
          <h2 className="landing-title text-[clamp(3rem,min(7vw,13svh),8rem)]">{proof.title}</h2>
          <p className="mt-6 max-w-[42ch] text-xl text-muted">{proof.text}</p>
          <fieldset className="mt-8">
            <legend className="font-semibold">Take a payment out and see</legend>
            <div className="mt-3 flex flex-wrap gap-2">
              {[null, ...proof.canTakeOut].map((id) => (
                <button
                  key={id ?? 'none'}
                  type="button"
                  aria-pressed={takenOut === id}
                  className="min-h-12 rounded-full border border-control px-5 text-lg font-medium transition-[scale,background-color] duration-150 hover:bg-selected active:scale-97 aria-pressed:border-accent aria-pressed:bg-accent aria-pressed:text-accent-ink"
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
          <div data-paper className="on-paper landing-torn rounded-t-sm lg:-rotate-2">
          <table className="w-full text-left text-base tabular-nums sm:text-xl">
            <thead className="text-base text-muted">
              <tr>
                <th className="py-3 lg:py-[1.6svh] pl-4 font-normal sm:pl-6">Payment</th>
                <th className="py-3 lg:py-[1.6svh] pl-2 text-right font-normal">Amount</th>
                <th className="py-3 lg:py-[1.6svh] pr-4 pl-2 text-right font-normal sm:pr-2">
                  <span className="sm:hidden">Balance</span>
                  <span className="hidden sm:inline">Bank’s balance</span>
                </th>
                <th className="hidden py-3 lg:py-[1.6svh] pr-6 pl-2 text-right font-normal sm:table-cell">Should be</th>
              </tr>
            </thead>
            <tbody>
              <tr className="border-t border-line">
                <td className="py-3 lg:py-[1.6svh] pl-4 sm:pl-6">Start</td>
                <td />
                <td className="py-3 lg:py-[1.6svh] pr-4 pl-2 text-right sm:pr-2">{rupees(proof.start)}</td>
                <td className="hidden sm:table-cell" />
              </tr>
              {rows.map((row, index) => (
                <Row key={row.id} row={row} isChecked={index < checked} />
              ))}
            </tbody>
          </table>
            <p role="status" className="flex min-h-24 items-center border-t-2 border-control px-4 pt-3 text-2xl leading-tight font-semibold sm:px-6 sm:text-3xl">
              {found === -1
                ? checked >= rows.length && <span className="text-accent">Every balance fits. No row in between is missing.</span>
                : checked > found && (
                    <span className="text-danger">
                      {rupees(positive(rows[found].missing))} is missing between {rows[found - 1]?.name} and {rows[found].name}.
                    </span>
                  )}
            </p>
          </div>
          <p className="mt-6 max-w-[60ch] text-base text-muted">{proof.limit}</p>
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
      <td className="py-3 lg:py-[1.6svh] pl-4 sm:pl-6">
        <span className="flex items-center gap-2.5">
          <Mark state={isChecked ? (fits ? 'fits' : 'wrong') : 'waiting'} />
          {row.name}
        </span>
      </td>
      <td className="py-3 lg:py-[1.6svh] pl-2 text-right">{signed(row.amount)}</td>
      <td className="py-3 lg:py-[1.6svh] pr-4 pl-2 text-right sm:pr-2">
        {rupees(row.printed)}
        {isWrong && <span className="block text-sm font-normal text-danger sm:hidden">should be {rupees(row.expected)}</span>}
      </td>
      <td className={`landing-glide hidden py-3 lg:py-[1.6svh] pr-6 pl-2 text-right sm:table-cell ${isChecked ? '' : 'opacity-0'} ${isWrong ? 'text-danger' : 'text-muted'}`}>{rupees(row.expected)}</td>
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
