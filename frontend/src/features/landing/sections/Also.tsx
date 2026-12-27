import { also } from '../content'
import { wrap } from '../parts'

/** The smaller features, as quiet lines that light up one by one. */
export function Also() {
  return (
    <section className={`${wrap} grid gap-x-16 gap-y-8 py-20 lg:grid-cols-[1fr_1.4fr] lg:py-32`}>
      <h2 className="landing-title">{also.title}</h2>
      <ul className="landing-also grid gap-3 text-[clamp(1.375rem,2.5vw,2.75rem)] leading-tight font-medium text-pretty lg:gap-4">
        {also.items.map((item) => (
          <li key={item}>{item}</li>
        ))}
      </ul>
    </section>
  )
}
