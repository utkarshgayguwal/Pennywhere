import { useState, type ReactNode } from 'react'
import { features, type FeatureId } from '../content'
import { rise, ScrollTrigger, useMotion } from '../motion'
import { Line, Panel, Title, wrap } from '../parts'
import { books, budgets, freeToSpend, month, rupees, spent } from '../sample'

const pictures: Record<FeatureId, ReactNode> = { see: <Story />, plan: <Plan />, tidy: <Remember />, deeper: <Books /> }

/** On a wide screen one picture stays beside the text and changes with it. On a phone each text has its own. */
export function Features() {
  const [active, setActive] = useState<FeatureId>('see')
  const root = useMotion<HTMLElement>(rise)
  const list = useMotion<HTMLDivElement>((element) => {
    for (const group of element.querySelectorAll<HTMLElement>('[data-group]')) {
      ScrollTrigger.create({ trigger: group, start: 'top 55%', end: 'bottom 55%', onToggle: ({ isActive }) => isActive && setActive(group.dataset.group as FeatureId) })
    }
  }, '(min-width: 64rem)')

  return (
    <section ref={root} id="features" className={`${wrap} py-16 lg:py-20`}>
      <Title>{features.title}</Title>
      <div className="mt-12 grid gap-x-16 lg:grid-cols-[1fr_1.15fr]">
        <div ref={list} className="grid gap-16 lg:gap-0">
          {features.groups.map((group) => (
            <article key={group.id} data-group={group.id} className={`landing-glide flex flex-col justify-center lg:min-h-[70vh] ${active === group.id ? '' : 'lg:opacity-45'}`}>
              <h3 className="text-3xl font-semibold">{group.title}</h3>
              <p className="mt-3 max-w-[42ch] text-xl text-pretty">{group.text}</p>
              <ul className="mt-5 grid gap-2">
                {group.points.map((point) => (
                  <li key={point} className="flex gap-3">
                    <svg viewBox="0 0 24 24" className="mt-0.5 size-5 shrink-0 text-accent" fill="none" stroke="currentColor" strokeWidth="2.25" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
                      <path d="m5 12.5 4.5 4.5 9.5-10" />
                    </svg>
                    {point}
                  </li>
                ))}
              </ul>
              <div className="mt-8 lg:hidden">{pictures[group.id]}</div>
            </article>
          ))}
        </div>
        <div className="hidden lg:block" aria-hidden>
          <div className="sticky top-16 grid h-[calc(100dvh-4rem)] items-center">
            {features.groups.map((group) => (
              <div key={group.id} className={`landing-glide col-start-1 row-start-1 ${active === group.id ? '' : 'pointer-events-none translate-y-6 opacity-0'}`}>
                {pictures[group.id]}
              </div>
            ))}
          </div>
        </div>
      </div>
    </section>
  )
}

function Story() {
  const top = month.spending[0]
  const bars = [
    { name: 'Sep', earned: 62, spent: 44 },
    { name: 'Oct', earned: 62, spent: 41 },
    { name: 'Nov', earned: 62, spent: 38 },
  ]
  return (
    <Panel label="A dashboard with the money story of November and income and spending by month">
      <p className="text-muted">Money story</p>
      <p className="mt-2 text-xl leading-snug">
        You spent {rupees(spent)} in {month.name}, ₹3,000 less than the month before. Most of it, {rupees(top.amount)}, went to {top.part.name}.
      </p>
      <p className="mt-6 flex gap-5 border-t border-line pt-5 text-muted">
        <span className="flex items-center gap-2">
          <span className="size-3 rounded-sm bg-(--chart-earned)" /> Earned
        </span>
        <span className="flex items-center gap-2">
          <span className="size-3 rounded-sm bg-(--chart-spent)" /> Spent
        </span>
      </p>
      <div className="mt-4 grid h-44 grid-cols-3 gap-6 border-b border-line">
        {bars.map((bar) => (
          <div key={bar.name} className="flex items-end justify-center gap-1">
            <span className="w-8 rounded-t bg-(--chart-earned)" style={{ height: `${(bar.earned / 62) * 100}%` }} />
            <span className="w-8 rounded-t bg-(--chart-spent)" style={{ height: `${(bar.spent / 62) * 100}%` }} />
          </div>
        ))}
      </div>
      <div className="mt-2 grid grid-cols-3 gap-6 text-center text-muted">
        {bars.map((bar) => (
          <span key={bar.name}>{bar.name}</span>
        ))}
      </div>
    </Panel>
  )
}

function Plan() {
  return (
    <Panel label={`Free to spend is ${rupees(freeToSpend)}, with three budgets below it`}>
      <p className="text-muted">Free to spend</p>
      <p className="landing-title mt-1 text-5xl tabular-nums">{rupees(freeToSpend)}</p>
      <div className="mt-4">
        <Line name="Earned" value={rupees(month.earned)} />
        <Line name="Less spent" value={rupees(spent)} />
        <Line name="Less invested" value={rupees(month.invested)} />
        <Line name="Less recurring payments still due" value={rupees(month.stillDue)} />
      </div>
      <div className="mt-4 grid gap-4 border-t border-line pt-5">
        {budgets.map((budget) => {
          const over = budget.spent - budget.limit
          return (
            <div key={budget.name}>
              <span className="flex justify-between gap-4 tabular-nums">
                <span>
                  {budget.name} <span className="text-muted">of {rupees(budget.limit)}</span>
                </span>
                <span className={over > 0 ? 'font-semibold text-danger' : ''}>{over > 0 ? `${rupees(over)} over` : `${rupees(-over)} left`}</span>
              </span>
              <span className="mt-1.5 block h-2 overflow-hidden rounded-full bg-line">
                <span className={`block h-full rounded-full ${over > 0 ? 'bg-danger' : 'bg-accent'}`} style={{ width: `${Math.min(100, (budget.spent / budget.limit) * 100)}%` }} />
              </span>
            </div>
          )
        })}
      </div>
    </Panel>
  )
}

function Remember() {
  return (
    <Panel label="The app asks whether Kirana Corner should always be Groceries">
      <p className="flex justify-between gap-4 text-muted tabular-nums">
        <span>04/11/2026</span>
        <span className="font-semibold text-ink">−{rupees(1240)}</span>
      </p>
      <p className="mt-2 text-xl font-semibold">Kirana Corner</p>
      <p className="text-muted">UPI/DR/441955/KIRANA CORNER/PAY</p>
      <p className="mt-5 flex items-center justify-between rounded-md border border-control px-3 py-2.5">
        Food › Groceries
        <svg viewBox="0 0 24 24" className="size-5 text-muted" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
          <path d="m7 10 5 5 5-5" />
        </svg>
      </p>
      <div className="mt-5 rounded-md bg-selected p-4">
        <p>Always use Groceries for Kirana Corner?</p>
        <p className="mt-3 flex flex-wrap gap-2">
          <span className="rounded-md bg-accent px-4 py-2 font-semibold text-accent-ink">Always</span>
          <span className="rounded-md border border-control px-4 py-2 font-semibold">Just this one</span>
        </p>
      </div>
    </Panel>
  )
}

function Books() {
  const sum = (rows: { amount: number }[]) => rows.reduce((total, row) => total + row.amount, 0)
  return (
    <Panel label={`A trial balance where debit and credit are both ${rupees(sum(books.debit))}`}>
      <p className="text-muted">Trial balance, {month.name}</p>
      <div className="mt-4 grid grid-cols-[minmax(0,1fr)_auto_auto] gap-x-5 tabular-nums sm:gap-x-10">
        <span className="pb-2 text-muted">Account</span>
        <span className="pb-2 text-right text-muted">Debit</span>
        <span className="pb-2 text-right text-muted">Credit</span>
        {[...books.debit.map((row) => ({ ...row, isDebit: true })), ...books.credit.map((row) => ({ ...row, isDebit: false }))].map((row) => (
          <div key={row.name} className="col-span-3 grid grid-cols-subgrid border-t border-line py-2.5">
            <span>{row.name}</span>
            <span className="text-right">{row.isDebit && rupees(row.amount)}</span>
            <span className="text-right">{!row.isDebit && rupees(row.amount)}</span>
          </div>
        ))}
        <div className="col-span-3 grid grid-cols-subgrid border-t-2 border-control pt-3 font-semibold">
          <span>Total</span>
          <span className="text-right">{rupees(sum(books.debit))}</span>
          <span className="text-right">{rupees(sum(books.credit))}</span>
        </div>
      </div>
      <p className="mt-6 flex items-center gap-3 rounded-md bg-selected p-4">
        <svg viewBox="0 0 24 24" className="size-6 shrink-0 text-accent" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round">
          <rect x="5" y="11" width="14" height="9" rx="1.5" />
          <path d="M8 11V8a4 4 0 0 1 8 0v3" />
        </svg>
        {month.name} is closed. Its totals can’t change until you reopen it.
      </p>
    </Panel>
  )
}
