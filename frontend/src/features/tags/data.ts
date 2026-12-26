import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { reload, type Entry, type Transaction } from '../transactions/data'

/** A label with everything that its payments cost together. */
export type Tag = {
  id: number
  name: string
  spent: string
  count: number
  from: string | null
  to: string | null
  categories: { name: string; amount: string }[]
}

/** One payment gets exactly the chosen tags. Several only get them added. */
export type Tagging = Transaction | Entry | number[]

export const useTags = () => useQuery({ queryKey: ['tags'], queryFn: () => api<Tag[]>('GET', '/tags') })

export function useTagging() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ target, tags }: { target: Tagging; tags: string[] }) =>
      Array.isArray(target)
        ? api<unknown>('POST', '/transactions/tags', { ids: target, tags })
        : api<unknown>('PUT', `/${target.by_hand ? 'entries' : 'transactions'}/${target.id}/tags`, { tags }),
    onSuccess: () => reload(client),
  })
}
