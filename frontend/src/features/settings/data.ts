import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type Bank = { id: number; name: string }

export type BankAccount = {
  id: number
  bank: Bank
  nickname: string
  last_four: string | null
  opening_balance: string
  opening_date: string | null
}

export const useBanks = () => useQuery({ queryKey: ['banks'], queryFn: () => api<Bank[]>('GET', '/banks') })
export const useBankAccounts = () => useQuery({ queryKey: ['bank-accounts'], queryFn: () => api<BankAccount[]>('GET', '/bank-accounts') })

type Change = { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: unknown }

/** Sends one change to a list, then loads the list again. */
export function useChange(list: 'bank-accounts') {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: Change) => api<unknown>(method, `/${list}${path}`, body),
    onSuccess: () => client.invalidateQueries({ queryKey: [list] }),
  })
}
