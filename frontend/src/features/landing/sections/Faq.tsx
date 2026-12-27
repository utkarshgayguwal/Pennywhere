import { questions } from '../content'
import { wrap } from '../parts'

export function Faq() {
  return (
    <section id="questions" className="relative bg-page">
      <div className={`${wrap} grid py-20 lg:py-32 gap-x-16 gap-y-8 lg:grid-cols-[1fr_1.4fr]`}>
        <h2 className="landing-title">{questions.title}</h2>
        <div className="border-t border-line">
          {questions.items.map((item, index) => (
            // One name lets only one answer be open at a time.
            <details key={item.question} name="questions" open={index === 0} className="group border-b border-line">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-6 py-5 text-2xl font-medium hover:text-accent [&::-webkit-details-marker]:hidden">
                {item.question}
                <svg viewBox="0 0 24 24" className="size-6 shrink-0 text-accent transition-transform duration-200 group-open:rotate-45 motion-reduce:transition-none" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden>
                  <path d="M12 5v14M5 12h14" />
                </svg>
              </summary>
              <p className="max-w-[60ch] pb-6 text-xl text-muted">{item.answer}</p>
            </details>
          ))}
        </div>
      </div>
    </section>
  )
}
