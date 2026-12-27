import { Piles } from '../coins'
import { hero } from '../content'
import { dropCoins, gsap, useMotion } from '../motion'
import { Action, wrap } from '../parts'

/** The month of the headline in coins. On a wide screen the piles grow to the right, so the headline stands above the low ones. */
export function Hero() {
  const root = useMotion<HTMLElement>((section) => {
    gsap
      .timeline({ defaults: { ease: 'expo.out', duration: 0.9 } })
      .from('[data-line]', { yPercent: 105, stagger: 0.07 })
      .from('[data-hero]', { y: 20, opacity: 0, stagger: 0.07 }, 0.2)
    dropCoins(section, { delay: 0.15 })
  })

  return (
    <section ref={root} id="top" className="on-green overflow-clip">
      <div className={`${wrap} relative flex flex-col gap-10 pt-8 pb-5 lg:min-h-[calc(100svh-4rem)] lg:justify-between lg:gap-0 lg:pt-[4svh]`}>
        <div className="grid gap-x-12 gap-y-6 lg:grid-cols-[auto_minmax(0,28rem)] lg:justify-between">
          <h1 className="landing-title text-[clamp(3.25rem,min(8.6vw,16svh),11rem)] leading-[0.86]! whitespace-nowrap" aria-label={hero.title.join(' ')}>
            {hero.title.map((line) => (
              // The room below keeps the tails of letters such as y inside the mask.
              <span key={line} className="-mb-[0.18em] block overflow-hidden pb-[0.18em]" aria-hidden>
                <span data-line className="block">
                  {line}
                </span>
              </span>
            ))}
          </h1>
          <div className="lg:pt-[1.5svh]">
            <p data-hero className="max-w-prose text-xl text-pretty">
              {hero.text}
            </p>
            <div data-hero className="mt-6 flex flex-wrap gap-3">
              <Action to="/register" isLarge>
                Create your account
              </Action>
              <Action to="#how" look="secondary" isLarge>
                See how it works
              </Action>
            </div>
          </div>
        </div>
        <div>
          <Piles className="lg:-mt-24" />
          <div data-hero className="mt-5 flex flex-wrap justify-between gap-x-8 gap-y-1 border-t border-line pt-4 text-base text-muted">
            <p>{hero.facts}</p>
            <p>{hero.coins}</p>
          </div>
        </div>
      </div>
    </section>
  )
}
