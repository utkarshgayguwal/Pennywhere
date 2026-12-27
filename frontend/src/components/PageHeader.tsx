import type { ReactNode } from 'react'

type Props = { title: string; note?: ReactNode; children?: ReactNode }

/** The title of a screen, a line about it, and its main button. The button goes below when there is no room beside the text. */
export function PageHeader({ title, note, children }: Props) {
  return (
    <header className="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
      <div className={note ? 'min-w-0 grow basis-80' : 'min-w-0'}>
        <h1 className="text-2xl font-semibold">{title}</h1>
        {note && <p className="mt-1 max-w-prose text-muted">{note}</p>}
      </div>
      {children}
    </header>
  )
}
