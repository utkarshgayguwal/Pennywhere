import { reads } from '../content'
import { gsap, useMotion } from '../motion'
import { wrap } from '../parts'
import { readRows, rupees } from '../sample'

/** Each line of the statement, and the same payment in words. Scrolling reads them one by one. */
export function Reads() {
  const root = useMotion<HTMLElement>((section) => {
    for (const row of section.querySelectorAll('[data-row]')) {
      gsap
        .timeline({ scrollTrigger: { trigger: row, start: 'top 88%', end: 'top 50%', scrub: 0.4 } })
        .fromTo(row.querySelector('[data-clean]'), { clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0% 0 0)', ease: 'none', duration: 1 })
        .fromTo(row.querySelector('[data-raw]'), { opacity: 1 }, { opacity: 0.7, ease: 'none', duration: 1 }, 0)
    }
  })

  return (
    <section ref={root} className={`${wrap} py-20 lg:py-32`}>
      <h2 className="landing-title text-[clamp(2.75rem,6.4vw,7rem)]">
        <span className="block text-muted">{reads.before}</span>
        {reads.after}
      </h2>
      <ol className="mt-12 lg:mt-20">
        {readRows.map((row) => (
          <li key={row.raw} data-row className="grid items-baseline gap-x-8 gap-y-1 border-t border-line py-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2.4fr)] lg:py-6">
            <span data-raw className="font-mono text-[0.8125rem] break-words sm:text-base">
              {row.raw}
            </span>
            <span data-clean className="flex flex-wrap items-baseline justify-between gap-x-8">
              <span className="landing-title text-[clamp(2rem,4.6vw,5rem)] leading-[1.1]">{row.name}</span>
              <span className="flex items-center justify-between gap-6 max-lg:w-full lg:grow text-lg sm:text-2xl lg:max-w-[26rem]">
                <span className="flex items-center gap-3">
                  <span className="size-4 rounded-full" style={{ background: row.part.colour }} />
                  {row.category}
                </span>
                <span className="font-semibold tabular-nums">
                  {row.amount > 0 ? '+' : '−'}
                  {rupees(Math.abs(row.amount))}
                </span>
              </span>
            </span>
          </li>
        ))}
      </ol>
    </section>
  )
}
