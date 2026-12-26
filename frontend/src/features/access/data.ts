import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'

/** Transactions include the totals. */
export type Scope = 'totals' | 'transactions'
export type Status = 'waiting' | 'active' | 'declined' | 'stopped' | 'expired'

export const scopeNames: Record<Scope, string> = { totals: 'your totals', transactions: 'your totals and transactions' }

/** One time that an admin looked. */
export type View = { id: number; seen_at: string; scope: Scope; from: string; to: string; page?: number }

export type Grant = {
  id: number
  admin: { name: string; email: string } | null
  status: Status
  scope: Scope
  reason: string
  /** Of a request for more: until when this admin can see your totals anyway. */
  sees_totals_until: string | null
  asked_at: string
  granted_at: string | null
  expires_at: string | null
  declined_at: string | null
  stopped_at: string | null
  views_count: number
  views: View[]
}

/** Also loaded for the menu, which shows how many requests wait for an answer. */
export const useGrants = (page = 1) => useQuery({ queryKey: ['access', page], queryFn: () => apiPage<Grant, { waiting: number }>(`/access?page=${page}`) })

type Answer = { id: number } & ({ action: 'allow'; scope: Scope; days: number } | { action: 'decline' | 'stop' })

export function useAnswer() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ id, action, ...body }: Answer) => api<unknown>('POST', `/access/${id}/${action}`, body),
    // Also after a refusal: the request may have been taken back, or the access may have ended.
    onSettled: () => client.invalidateQueries({ queryKey: ['access'] }),
  })
}
