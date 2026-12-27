import type { UseQueryResult } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { ErrorMessage } from '../components/Message'

type Props<T> = { title: string; query: UseQueryResult<T>; children: (data: T) => ReactNode }

/** The frame every dashboard block shares. One block that fails leaves the others alone. */
export function Block<T>({ title, query, children }: Props<T>) {
  return (
    <section className="h-full rounded-lg border border-line bg-surface p-4 sm:p-5">
      <h2 className="text-sm font-medium text-muted">{title}</h2>
      {query.isPending && <p className="mt-2 text-muted">Loading…</p>}
      <ErrorMessage error={query.error} />
      {query.data !== undefined && <div className={query.isPlaceholderData ? 'opacity-60' : ''}>{children(query.data)}</div>}
    </section>
  )
}
