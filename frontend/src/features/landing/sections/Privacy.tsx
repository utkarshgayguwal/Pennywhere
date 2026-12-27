import { privacy } from '../content'
import { rise, useMotion } from '../motion'
import { Title, wrap } from '../parts'

export function Privacy() {
  const root = useMotion<HTMLElement>(rise)

  return (
    <section ref={root} id="privacy" className={`${wrap} grid gap-x-16 gap-y-10 py-20 lg:grid-cols-[1fr_1.4fr] lg:py-28`}>
      <Title className="self-start lg:sticky lg:top-28">{privacy.title}</Title>
      <dl>
        {privacy.facts.map((fact) => (
          <div key={fact.title} data-rise className="border-t border-line py-6 first:border-0 first:pt-0">
            <dt className="text-2xl font-semibold">{fact.title}</dt>
            <dd className="mt-2 max-w-[56ch] text-muted">{fact.text}</dd>
          </div>
        ))}
      </dl>
    </section>
  )
}
