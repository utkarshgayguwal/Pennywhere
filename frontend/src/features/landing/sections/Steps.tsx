import type { ReactNode } from 'react'
import { how } from '../content'
import { rise, useMotion } from '../motion'
import { Line, Title, wrap } from '../parts'
import { freeToSpend, month, parts, rupees, spent } from '../sample'

export function Steps() {
  const root = useMotion<HTMLElement>(rise)
  const pictures = [<AddPdf key="add" />, <CheckPreview key="check" />, <SeeMonth key="see" />]

  return (
    <section ref={root} id="how" className="on-mint">
      <div className={`${wrap} py-20 lg:py-28`}>
        <Title>{how.title}</Title>
        <ol className="mt-12 grid gap-x-10 gap-y-14 lg:mt-16 lg:grid-cols-3">
          {how.steps.map((step, index) => (
            <li key={step.title} data-rise className="flex flex-col">
              <h3 className="flex items-end gap-4 text-3xl leading-none font-semibold">
                <span className="landing-title text-[clamp(5rem,9vw,10rem)] leading-[0.75]!" aria-hidden>
                  {index + 1}
                </span>
                {step.title}
              </h3>
              <p className="mt-6 max-w-[42ch] text-muted">{step.text}</p>
              <div className="mt-auto pt-8">{pictures[index]}</div>
            </li>
          ))}
        </ol>
      </div>
    </section>
  )
}

const Picture = ({ label, children }: { label: string; children: ReactNode }) => (
  <div role="img" aria-label={label} className="on-paper flex min-h-72 flex-col justify-center rounded-2xl p-6 text-lg">
    {children}
  </div>
)

const AddPdf = () => (
  <Picture label="Choosing a statement PDF and typing its password">
    <p className="font-medium">Statement PDF</p>
    <p className="mt-1 flex items-center gap-3 rounded-md border border-control px-3 py-2">
      <svg viewBox="0 0 24 24" className="size-6 shrink-0 text-accent" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
        <path d="M14 3H7a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V7Zm0 0v4h4M9 12h6M9 16h4" />
      </svg>
      <span className="truncate">statement-nov.pdf</span>
    </p>
    <p className="mt-4 font-medium">PDF password</p>
    <p className="mt-1 rounded-md border border-control px-3 py-2 tracking-[0.3em]">••••••••</p>
  </Picture>
)

const CheckPreview = () => (
  <Picture label="A preview of three payments with suggested categories">
    {[
      { name: 'Kirana Corner', part: parts.food },
      { name: 'City Metro', part: parts.transport },
      { name: 'R Menon', part: parts.home },
    ].map(({ name, part }) => (
      <div key={name} className="flex items-center justify-between gap-3 border-b border-line py-2.5 last:border-0">
        <span className="truncate">{name}</span>
        <span className="flex shrink-0 items-center gap-2 rounded-md border border-control px-2.5 py-1">
          <span className="size-2.5 rounded-sm" style={{ background: part.colour }} />
          {part.name}
        </span>
      </div>
    ))}
  </Picture>
)

const SeeMonth = () => (
  <Picture label={`${month.name}: ${rupees(freeToSpend)} free to spend`}>
    <p className="text-muted">Free to spend</p>
    <p className="landing-title text-4xl tabular-nums">{rupees(freeToSpend)}</p>
    <div className="mt-3">
      <Line name="Earned" value={rupees(month.earned)} />
      <Line name="Spent" value={rupees(spent)} />
      <Line name="Invested" value={rupees(month.invested)} />
    </div>
  </Picture>
)
