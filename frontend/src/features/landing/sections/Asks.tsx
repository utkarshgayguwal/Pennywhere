import { asks } from '../content'
import { gsap, rise, useMotion } from '../motion'
import { Line, Title, wrap } from '../parts'
import { everyMonth, month, rupees, spent } from '../sample'

const total = everyMonth.reduce((sum, item) => sum + item.amount, 0)

export function Asks() {
  const root = useMotion<HTMLElement>((section) => {
    rise(section)
    gsap.from('[data-slice]', { strokeDasharray: '0 100', duration: 1.1, ease: 'expo.out', stagger: 0.06, scrollTrigger: { trigger: '[data-ring]', start: 'top 80%', once: true } })
  })

  return (
    <section ref={root} className={`${wrap} py-16 lg:py-20`}>
      <Title className="max-w-[20ch]!">{asks.title}</Title>
      <div className="mt-10 grid gap-4 lg:grid-cols-[1.25fr_1fr] lg:gap-6">
        <article data-rise className="rounded-xl border border-line bg-surface p-5 sm:p-8 lg:row-span-2">
          <Ask {...asks.where} />
          <div className="mt-8 flex flex-wrap items-center gap-x-10 gap-y-6">
            <Ring />
            <div className="min-w-56 flex-1 text-base">
              {month.spending.map(({ part, amount }) => (
                <Line key={part.id} name={part.name} value={rupees(amount)} dot={part.colour} />
              ))}
            </div>
          </div>
        </article>
        <article data-rise className="rounded-xl bg-selected p-5 sm:p-8">
          <Ask {...asks.fixed} />
          <p className="landing-title mt-6 text-5xl tabular-nums">{rupees(total)}</p>
          <p className="mt-2 text-base text-muted">{everyMonth.map((item) => `${item.name} ${rupees(item.amount)}`).join(', ')}</p>
        </article>
        <article data-rise className="rounded-xl border border-line p-5 sm:p-8">
          <Ask {...asks.agree} />
          <dl className="mt-6 grid grid-cols-3 gap-3 text-base tabular-nums">
            {[
              ['Your records', 24000],
              ['Bank', 24000],
              ['Difference', 0],
            ].map(([name, amount]) => (
              <div key={name}>
                <dt className="text-muted">{name}</dt>
                <dd className="text-xl font-semibold">{rupees(Number(amount))}</dd>
              </div>
            ))}
          </dl>
        </article>
      </div>
    </section>
  )
}

function Ask({ question, answer }: { question: string; answer: string }) {
  return (
    <>
      <h3 className="text-2xl leading-tight font-semibold text-balance">{question}</h3>
      <p className="mt-2 max-w-[44ch] text-muted">{answer}</p>
    </>
  )
}

/** Each slice starts where the ones before it end. */
const slices = month.spending.map(({ part, amount }, index) => ({
  part,
  share: (amount / spent) * 100,
  before: (month.spending.slice(0, index).reduce((sum, item) => sum + item.amount, 0) / spent) * 100,
}))

function Ring() {
  return (
    <div data-ring className="relative mx-auto size-56 shrink-0 sm:mx-0">
      <svg viewBox="0 0 42 42" className="size-full -rotate-90" aria-hidden>
        {slices.map(({ part, share, before }) => (
          <circle key={part.id} data-slice cx="21" cy="21" r="15.915" fill="none" stroke={part.colour} strokeWidth="6.5" strokeDasharray={`${share - 0.7} ${100 - share + 0.7}`} strokeDashoffset={-before} />
        ))}
      </svg>
      <p className="absolute inset-0 grid place-content-center text-center text-2xl leading-tight font-semibold tabular-nums">
        {rupees(spent)}
        <span className="text-base font-normal text-muted">{month.name}</span>
      </p>
    </div>
  )
}
