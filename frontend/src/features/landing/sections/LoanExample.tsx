import { useId, useState } from 'react'
import { loan as words } from '../content'
import { durationText, leastMonthly, payBack } from '../loan'
import { rise, useMotion } from '../motion'
import { wrap } from '../parts'
import { rupees } from '../sample'

const inPaise = (rupeesOnly: number) => BigInt(rupeesOnly) * 100n
/** Whole rupees are enough here. Half up, like everywhere. */
const inRupees = (paise: bigint) => (paise + 50n) / 100n

export function LoanExample() {
  const root = useMotion<HTMLElement>(rise)
  const [owed, setOwed] = useState(2000000)
  const [rate, setRate] = useState(850)
  const [emi, setEmi] = useState(25000)
  const [extra, setExtra] = useState(5000)
  const [once, setOnce] = useState(100000)

  // A bigger loan or rate can need a bigger EMI, or it would never end.
  const least = Number(leastMonthly(inPaise(owed), BigInt(rate)) / 100n)
  const lowest = Math.ceil(least / 500) * 500
  const paid = Math.max(emi, lowest)
  const now = payBack({ owed: inPaise(owed), rate: BigInt(rate), monthly: inPaise(paid) })
  const sooner = payBack({ owed: inPaise(owed - once), rate: BigInt(rate), monthly: inPaise(paid + extra) })
  if (!now || !sooner) return null

  const months = now.months - sooner.months
  const saved = now.interest - sooner.interest

  return (
    <section ref={root} className="border-y border-line bg-surface">
      <div className={`${wrap} grid gap-x-[6vw] gap-y-12 py-20 lg:grid-cols-[1fr_1.15fr] lg:py-32`}>
        <div>
          <h2 data-rise className="landing-title text-[clamp(2.75rem,5.4vw,6rem)]">
            {words.title}
          </h2>
          <p data-rise className="mt-5 max-w-[44ch] text-xl text-pretty text-muted">
            {words.text}
          </p>
          <div data-rise className="mt-10 grid gap-x-10 gap-y-4 sm:grid-cols-2 sm:[&>:last-child]:col-span-2">
            <Slider label="You owe" value={owed} shown={rupees(owed)} min={500000} max={7500000} step={100000} onChange={setOwed} />
            <Slider label="Interest a year" value={rate} shown={`${rate / 100}%`} min={700} max={1400} step={25} onChange={setRate} />
            <Slider label="EMI" value={paid} shown={rupees(paid)} min={lowest} max={Math.max(100000, lowest * 2)} step={500} onChange={setEmi} />
            <Slider label="Extra each month" value={extra} shown={rupees(extra)} min={0} max={30000} step={500} onChange={setExtra} />
            <Slider label="One payment now" value={once} shown={rupees(once)} min={0} max={500000} step={10000} onChange={setOnce} />
          </div>
        </div>
        <div data-rise className="flex flex-col justify-center" aria-live="polite">
          {months > 0 || saved > 0n ? (
            <p className="landing-title text-[clamp(2.75rem,6.4vw,7rem)] tabular-nums">
              {months > 0 && `${durationText(months)} sooner, and `}
              <span className="text-accent">{rupees(inRupees(saved))}</span> less interest.
            </p>
          ) : (
            <p className="landing-title text-[clamp(2.75rem,6.4vw,7rem)]">Pay something extra to see what it saves.</p>
          )}
          <div className="mt-10 grid gap-8">
            <Bar name="As it is" months={now.months} interest={now.interest} width={100} />
            <Bar name="With extra" months={sooner.months} interest={sooner.interest} width={(sooner.months / now.months) * 100} isExtra />
          </div>
          <p className="mt-8 max-w-[56ch] text-base text-muted">{words.note}</p>
        </div>
      </div>
    </section>
  )
}

type SliderProps = { label: string; value: number; shown: string; min: number; max: number; step: number; onChange: (value: number) => void }

function Slider({ label, value, shown, min, max, step, onChange }: SliderProps) {
  const id = useId()
  return (
    <div>
      <label htmlFor={id} className="flex justify-between gap-4 text-lg">
        {label}
        <span className="font-semibold tabular-nums">{shown}</span>
      </label>
      <input id={id} type="range" min={min} max={max} step={step} value={value} aria-valuetext={shown} onChange={(event) => onChange(event.target.valueAsNumber)} />
    </div>
  )
}

function Bar({ name, months, interest, width, isExtra = false }: { name: string; months: number; interest: bigint; width: number; isExtra?: boolean }) {
  return (
    <div>
      <p className="flex flex-wrap justify-between gap-x-4 text-lg tabular-nums">
        <span className="font-semibold">
          {name}: {durationText(months)}
        </span>
        <span className="text-muted">{rupees(inRupees(interest))} interest</span>
      </p>
      <span className="mt-2 block h-9 rounded-full bg-page" aria-hidden>
        <span className={`landing-glide block h-full rounded-full ${isExtra ? 'bg-accent' : 'bg-control'}`} style={{ width: `${width}%` }} />
      </span>
    </div>
  )
}
