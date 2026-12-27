import { AskForm } from '../features/questions/AskForm'

/** The answer opens on the transactions screen, above the payments it is made of. */
export function AskWidget({ title }: { title: string }) {
  return (
    <section aria-label={title} className="h-full rounded-lg border border-line bg-surface p-5">
      <AskForm />
    </section>
  )
}
