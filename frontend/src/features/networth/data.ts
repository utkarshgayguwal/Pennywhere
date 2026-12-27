import { useMutation, useQuery, useQueryClient, type QueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

type Totals = { owned: string; owed: string; net_worth: string }

export type Month = Totals & { month: string; day: string }

export type Holding = {
  id: number
  name: string
  type: 'asset' | 'liability'
  is_bank: boolean
  /** Someone the user lent to or owes. */
  is_person: boolean
  /** What it is worth, or what is still owed. */
  amount: string
  /** The payments alone can't be the whole story, so the user has to say what is left. */
  needs_value: boolean
  /** Typed by the user, newest first. */
  values: { id: number; valued_on: string; amount: string }[]
}

export type NetWorth = Totals & {
  date: string
  change: { since: string; amount: string } | null
  months: Month[]
  accounts: Holding[]
}

export const useNetWorth = () => useQuery({ queryKey: ['net-worth'], queryFn: () => api<NetWorth>('GET', '/net-worth') })

/** A goal follows what its account is worth, also on the dashboard. */
function reload(client: QueryClient) {
  client.invalidateQueries({ queryKey: ['goals'] })
  client.invalidateQueries({ queryKey: ['dashboard'] })
  return client.invalidateQueries({ queryKey: ['net-worth'] })
}

export function useSaveValue() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ accountId, ...body }: { accountId: number; amount: string; date: string }) => api<unknown>('PUT', `/net-worth/accounts/${accountId}`, body),
    onSuccess: () => reload(client),
  })
}

export function useRemoveValue() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (id: number) => api<void>('DELETE', `/net-worth/values/${id}`),
    onSuccess: () => reload(client),
  })
}
