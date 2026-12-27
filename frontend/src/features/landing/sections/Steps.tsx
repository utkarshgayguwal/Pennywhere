import type { ReactNode } from 'react'
import { how } from '../content'
import { rise, useMotion } from '../motion'
import { Line, Title, wrap } from '../parts'
import { freeToSpend, month, parts, rupees, spent } from '../sample'

export function Steps() {
  const root = useMotion<HTMLElement>(rise)
  const pictures = [<AddPdf key="add" />, <CheckPreview key="check" />, <SeeMonth key="see" />]

  return (
    <section ref={root} id="how" className="landing-screen on-mint">
      <div className={`${wrap} landing-room`}>
        <Title>{how.title}</Title>
        <ol className="mt-12 grid gap-x-10 gap-y-14 lg:mt-[clamp(1.5rem,5svh,4rem)] lg:grid-cols-3">
          {how.steps.map((step, index) => (
            <li key={step.title} data-rise className="flex flex-col lg:row-span-3 lg:grid lg:grid-rows-subgrid lg:gap-y-0">
              <h3 className="flex items-end gap-4 text-3xl leading-none font-semibold">
                <span className="landing-title text-[clamp(5rem,9vw,10rem)] leading-[0.75]! lg:text-[clamp(4.5rem,min(9vw,16svh),10rem)]" aria-hidden>
                  {index + 1}
                </span>
                {step.title}
              </h3>
              <p className="mt-6 max-w-[42ch] text-muted lg:mt-[clamp(1rem,2.4svh,1.5rem)]">{step.text}</p>
              <div className="mt-auto pt-8 lg:mt-0 lg:pt-[clamp(1rem,3.2svh,2rem)]">{pictures[index]}</div>
            </li>
          ))}
        </ol>
      </div>
    </section>
  )
}

const Picture = ({ label, children }: { label: string; children: ReactNode }) => (
  <div role="img" aria-label={label} className="on-paper flex h-full min-h-72 flex-col justify-center rounded-2xl p-6 lg:min-h-60 lg:py-[clamp(0.75rem,2.4svh,1.5rem)] text-lg">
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
