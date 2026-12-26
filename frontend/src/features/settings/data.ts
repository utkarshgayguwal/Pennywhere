import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type Bank = { id: number; name: string; can_import: boolean }

export type BankAccount = {
  id: number
  bank: Bank
  nickname: string
  last_four: string | null
  opening_balance: string
  opening_date: string | null
  opening_locked: boolean
}

export type CategoryKind = 'expense' | 'income' | 'investment'

export type Category = {
  id: number
  parent_id: number | null
  kind: CategoryKind
  name: string
  colour: string | null
  is_system: boolean
  is_archived: boolean
}

export const useBanks = () => useQuery({ queryKey: ['banks'], queryFn: () => api<Bank[]>('GET', '/banks') })
export const useBankAccounts = () => useQuery({ queryKey: ['bank-accounts'], queryFn: () => api<BankAccount[]>('GET', '/bank-accounts') })
export const useCategories = () => useQuery({ queryKey: ['categories'], queryFn: () => api<Category[]>('GET', '/categories') })

type Change = { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: unknown }

/** Sends one change to a list, then loads the list again. */
export function useChange(list: 'bank-accounts' | 'categories') {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: Change) => api<unknown>(method, `/${list}${path}`, body),
    onSuccess: () => client.invalidateQueries({ queryKey: [list] }),
  })
}
