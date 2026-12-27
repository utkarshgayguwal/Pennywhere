import { privacy } from '../content'
import { rise, useMotion } from '../motion'
import { Title, wrap } from '../parts'

export function Privacy() {
  const root = useMotion<HTMLElement>(rise)

  return (
    <section ref={root} id="privacy" className="landing-screen on-green">
      <div className={`${wrap} landing-room`}>
        <Title className="text-muted">{privacy.title}</Title>
        <dl className="mt-12 lg:mt-[clamp(1.5rem,5svh,4rem)]">
          {privacy.facts.map((fact) => (
            <div key={fact.title} data-rise className="grid items-baseline gap-x-10 gap-y-2 border-t border-line py-6 lg:grid-cols-[1.35fr_1fr] lg:py-[clamp(0.75rem,2.8svh,1.75rem)]">
              <dt className="landing-title text-[clamp(2.25rem,4.8vw,5.25rem)] lg:text-[clamp(2.25rem,min(4.8vw,8.5svh),5.25rem)]">{fact.title}</dt>
              <dd className="max-w-[52ch] text-xl text-pretty">{fact.text}</dd>
            </div>
          ))}
        </dl>
      </div>
    </section>
  )
}
