import { hero } from '../content'
import { gsap, useMotion } from '../motion'
import { Action, wrap } from '../parts'
import { SortingStage } from './SortingStage'

export function Hero() {
  const root = useMotion<HTMLElement>(() => {
    gsap
      .timeline({ defaults: { ease: 'expo.out', duration: 0.9 } })
      .from('[data-word]', { yPercent: 110, stagger: 0.06 })
      .from('[data-hero]', { y: 20, opacity: 0, stagger: 0.07 }, 0.25)
      .from('[data-stage]', { y: 56, opacity: 0 }, 0.35)
  })

  return (
    <section ref={root} id="top" className="overflow-x-clip pt-10 pb-16 sm:pt-16 lg:pb-20">
      <div className={`${wrap} grid items-end gap-x-12 gap-y-6 lg:grid-cols-[auto_1fr]`}>
        <h1 className="landing-title text-[clamp(2.5rem,13vw,2.9rem)] sm:text-[clamp(3rem,8.2vw,5.5rem)] lg:whitespace-nowrap" aria-label={hero.title.join(' ')}>
          {hero.title.map((line) => (
            <span key={line} className="block" aria-hidden>
              {line.split(' ').map((word) => (
                // The room below keeps the tails of letters such as y inside the mask.
                <span key={word} className="mr-[0.22em] -mb-[0.16em] inline-block overflow-hidden pb-[0.16em] align-top last:mr-0">
                  <span data-word className="inline-block">
                    {word}
                  </span>
                </span>
              ))}
            </span>
          ))}
        </h1>
        <div>
          <p data-hero className="max-w-prose text-xl text-pretty">
            {hero.text}
          </p>
          <div data-hero className="mt-6 flex flex-wrap gap-3">
            <Action to="/register">Create your account</Action>
            <Action to="#how" look="secondary">
              See how it works
            </Action>
          </div>
        </div>
      </div>
      <div className={`${wrap} mt-10 lg:mt-14`}>
        <div data-stage>
          <SortingStage />
        </div>
        <p data-hero className="mt-5 text-base text-muted">
          {hero.facts}
        </p>
      </div>
    </section>
  )
}
