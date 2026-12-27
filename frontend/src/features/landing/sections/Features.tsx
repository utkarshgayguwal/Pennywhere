import { useState, type ReactNode } from 'react'
import { features } from '../content'
import { gsap, rise, useMotion } from '../motion'
import { Line, Title, wrap } from '../parts'
import { budgets, everyMonth, forecast, month, rupees, spent } from '../sample'

const fixed = everyMonth.reduce((sum, item) => sum + item.amount, 0)
const atBank = month.opening + month.earned - spent - month.invested

/** One wall of pieces of the app. Each draws itself when it comes into view. */
export function Features() {
  const root = useMotion<HTMLElement>((section) => {
    rise(section)
    for (const tile of section.querySelectorAll('[data-tile]')) {
      const scrollTrigger = { trigger: tile, start: 'top 80%', once: true }
      gsap.from(tile, { y: 48, opacity: 0, duration: 0.9, ease: 'expo.out', scrollTrigger })
      const [slices, bars, lines] = ['slice', 'bar', 'draw'].map((name) => tile.querySelectorAll(`[data-${name}]`))
      if (slices.length) gsap.from(slices, { strokeDasharray: '0 100', duration: 1.2, ease: 'expo.out', stagger: 0.07, delay: 0.2, scrollTrigger })
      if (bars.length) gsap.from(bars, { scaleX: 0, duration: 1.1, ease: 'expo.out', stagger: 0.1, delay: 0.25, scrollTrigger })
      if (lines.length) gsap.from(lines, { clipPath: 'inset(0 100% 0 0)', duration: 1.6, ease: 'power2.inOut', delay: 0.2, scrollTrigger })
    }
  })

  return (
    <section ref={root} id="features" className={`${wrap} landing-room`}>
      <Title>{features.title}</Title>
      <div className="mt-12 grid gap-4 lg:mt-[clamp(1.5rem,5svh,4rem)] lg:grid-cols-12 lg:gap-5">
        <Tile {...features.where} className="border border-line bg-surface lg:col-span-7 lg:row-span-2">
          <Where />
        </Tile>
        <Tile {...features.fixed} className="on-copper lg:col-span-5">
          <p className="landing-title mt-8 text-[clamp(4rem,7vw,7.5rem)] lg:mt-5 lg:text-[clamp(4rem,min(7vw,11svh),7.5rem)] tabular-nums">{rupees(fixed)}</p>
          <p className="mt-3 text-base text-pretty text-muted">{everyMonth.map((item) => `${item.name} ${rupees(item.amount)}`).join(', ')}</p>
        </Tile>
        <Tile {...features.closed} className="on-green lg:col-span-5">
          <Closed />
        </Tile>
        <Tile {...features.budgets} className="on-mint lg:col-span-4">
          <Budgets />
        </Tile>
        <Tile {...features.forecast} className="border border-line bg-surface lg:col-span-8">
          <Forecast />
        </Tile>
        <Tile {...features.remember} className="border border-line bg-surface lg:col-span-5">
          <Remember />
        </Tile>
        <Tile {...features.goals} className="on-copper lg:col-span-4">
          <Goal />
        </Tile>
        <Tile {...features.owes} className="on-mint lg:col-span-3">
          <div className="mt-auto pt-6 text-lg">
            <Line name="Kabir owes you" value={rupees(600)} />
            <Line name="You owe Meera" value={rupees(250)} />
          </div>
        </Tile>
      </div>
      <p data-rise className="mt-14 max-w-[34ch] text-[clamp(1.5rem,2.9vw,3rem)] leading-tight font-medium text-pretty sm:max-w-[52ch] lg:mt-20">
        <span className="text-muted">And also: </span>
        {features.more.join(', ').toLowerCase().replace('csv', 'CSV')}.
      </p>
    </section>
  )
}

function Tile({ title, text, className, children }: { title: string; text: string; className: string; children: ReactNode }) {
  return (
    <article data-tile className={`flex flex-col rounded-3xl p-6 sm:p-8 lg:py-[clamp(1.25rem,2.8svh,2rem)] ${className}`}>
      <h3 className="text-3xl leading-tight font-semibold text-balance">{title}</h3>
      <p className="mt-2 max-w-[44ch] text-muted">{text}</p>
      {children}
    </article>
  )
}

/** Each slice starts where the ones before it end. */
const slices = month.spending.map(({ part, amount }, index) => ({
  part,
  share: (amount / spent) * 100,
  before: (month.spending.slice(0, index).reduce((sum, item) => sum + item.amount, 0) / spent) * 100,
}))

/** Point at a category, or tap it, to see its share. */
function Where() {
  const [chosen, setChosen] = useState<string | null>(null)
  const shown = slices.find(({ part }) => part.id === chosen)

  return (
    <div className="my-auto flex flex-wrap items-center gap-x-[4vw] gap-y-8 pt-8 lg:pt-5">
      <div className="relative mx-auto w-full max-w-[26rem] lg:max-w-[clamp(14rem,42svh,26rem)] min-w-56 flex-1">
        <svg viewBox="0 0 42 42" className="w-full -rotate-90" aria-hidden>
          {slices.map(({ part, share, before }) => (
            <circle key={part.id} data-slice className={`landing-glide ${shown && shown.part !== part ? 'opacity-25' : ''}`} cx="21" cy="21" r="15.915" fill="none" stroke={part.colour} strokeWidth="8" strokeDasharray={`${share - 0.7} ${100 - share + 0.7}`} strokeDashoffset={-before} />
          ))}
        </svg>
        <p className="absolute inset-0 grid place-content-center text-center">
          <span className="landing-title text-[clamp(2rem,3.4vw,3.5rem)] tabular-nums">{shown ? `${Math.round(shown.share)}%` : rupees(spent)}</span>
          <span className="text-muted">{shown ? `for ${shown.part.name}` : month.name}</span>
        </p>
      </div>
      <div className="min-w-60 flex-1 text-lg" onPointerLeave={() => setChosen(null)}>
        {month.spending.map(({ part, amount }) => (
          <button
            key={part.id}
            type="button"
            aria-pressed={chosen === part.id}
            className={`landing-glide block w-full border-b border-line text-left last:border-0 ${shown && shown.part !== part ? 'opacity-50' : ''}`}
            onPointerEnter={(event) => event.pointerType === 'mouse' && setChosen(part.id)}
            onFocus={() => setChosen(part.id)}
            onBlur={() => setChosen(null)}
            onClick={() => setChosen(part.id)}
          >
            <Line name={part.name} value={rupees(amount)} dot={part.colour} />
          </button>
        ))}
      </div>
    </div>
  )
}

function Closed() {
  return (
    <div className="mt-auto pt-8 lg:pt-5">
      <dl className="grid grid-cols-2 gap-6 tabular-nums">
        {['Your records', 'Your bank'].map((name) => (
          <div key={name}>
            <dt className="text-muted">{name}</dt>
            <dd className="landing-title mt-1 text-[clamp(2.25rem,3.6vw,4rem)]">{rupees(atBank)}</dd>
          </div>
        ))}
      </dl>
      <p className="mt-6 flex items-center gap-3 border-t border-line pt-5 lg:mt-4 lg:pt-4 text-xl font-semibold text-accent">
        <svg viewBox="0 0 24 24" className="size-6 shrink-0" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
          <rect x="5" y="11" width="14" height="9" rx="1.5" />
          <path d="M8 11V8a4 4 0 0 1 8 0v3" />
        </svg>
        {month.name} is closed
      </p>
    </div>
  )
}

function Budgets() {
  return (
    <div className="mt-auto grid gap-5 pt-8">
      {budgets.map((budget) => {
        const over = budget.spent - budget.limit
        return (
          <div key={budget.name}>
            <span className="flex justify-between gap-4 text-lg tabular-nums">
              {budget.name}
              <span className={`font-semibold ${over > 0 ? 'text-danger' : ''}`}>{over > 0 ? `${rupees(over)} over` : `${rupees(-over)} left`}</span>
            </span>
            <span className="mt-1.5 block h-4 overflow-hidden rounded-full bg-surface">
              <span data-bar className={`block h-full origin-left rounded-full ${over > 0 ? 'bg-danger' : 'bg-accent'}`} style={{ width: `${Math.min(100, (budget.spent / budget.limit) * 100)}%` }} />
            </span>
          </div>
        )
      })}
    </div>
  )
}

function Forecast() {
  const top = 70000
  const all = [...forecast.known, ...forecast.coming.slice(1)]
  const at = (value: number, index: number) => [70 + index * 165, 220 - (value / top) * 200]
  const path = (values: number[], first: number) => `M${values.map((value, index) => at(value, first + index).join(' ')).join('L')}`

  return (
    <div data-draw className="mt-auto pt-6">
      <svg viewBox="0 0 800 262" className="w-full" role="img" aria-label={`From ${rupees(24000)} in November to ${rupees(62000)} in February`}>
        <path d={`${path(all, 0)}L730 220L70 220Z`} fill="var(--accent)" fillOpacity="0.14" />
        <path d="M40 220H760" stroke="var(--line)" />
        <path d={path(forecast.known, 0)} fill="none" stroke="var(--accent)" strokeWidth="5" strokeLinecap="round" />
        <path d={path(forecast.coming, 1)} fill="none" stroke="var(--accent)" strokeWidth="5" strokeLinecap="round" strokeDasharray="2 13" />
        {all.map((value, index) => {
          const [x, y] = at(value, index)
          return (
            <g key={forecast.months[index]} fill="var(--ink)" textAnchor="middle" className="text-[34px] sm:text-[19px]">
              <circle cx={x} cy={y} r="8" fill={index < 2 ? 'var(--accent)' : 'var(--surface)'} stroke="var(--accent)" strokeWidth="4" />
              <text x={x} y={y - 20} fontWeight="600">
                {rupees(value)}
              </text>
              <text x={x} y="250" fill="var(--muted)">
                {forecast.months[index]}
              </text>
            </g>
          )
        })}
      </svg>
    </div>
  )
}

/** The question the app asks after a correction. Both answers can be tried. */
function Remember() {
  const [answer, setAnswer] = useState<'always' | 'once' | null>(null)
  const button = 'min-h-13 rounded-full border px-6 font-semibold transition-[scale,background-color] duration-150 active:scale-97 motion-reduce:transition-none'

  return (
    <div className="mt-auto pt-8">
      <p className="text-2xl font-semibold">Always use Groceries for Kirana Corner?</p>
      <div className="mt-5 flex flex-wrap gap-3">
        <button type="button" aria-pressed={answer === 'always'} className={`${button} border-accent bg-accent text-accent-ink`} onClick={() => setAnswer('always')}>
          Always
        </button>
        <button type="button" aria-pressed={answer === 'once'} className={`${button} border-control hover:bg-selected`} onClick={() => setAnswer('once')}>
          Just this one
        </button>
      </div>
      <p role="status" className="mt-4 min-h-7 text-muted">
        {answer === 'always' && 'Next month, Kirana Corner is Groceries by itself.'}
        {answer === 'once' && 'Only this payment changes. The next one is suggested as before.'}
      </p>
    </div>
  )
}

function Goal() {
  return (
    <div className="mt-auto pt-8 tabular-nums">
      <p className="flex items-baseline justify-between gap-4">
        <span className="text-2xl font-semibold">Trip to Goa</span>
        On track
      </p>
      <span className="mt-3 block h-6 overflow-hidden rounded-full bg-control/40">
        <span data-bar className="block h-full w-3/4 origin-left rounded-full bg-accent" />
      </span>
      <p className="mt-3 text-muted">
        {rupees(45000)} of {rupees(60000)}
      </p>
    </div>
  )
}
