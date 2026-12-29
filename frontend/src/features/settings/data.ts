import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'

export type Bank = { id: number; name: string; can_import: boolean }

export type BankAccount = {
  id: number
  /** The same account in the ledger, next to cash and cards. */
  ledger_account_id: number
  bank: Bank
  nickname: string
  last_four: string | null
  opening_balance: string
  opening_date: string | null
  opening_locked: boolean
}

export type UpiIds = { upi_ids: { id: number; upi_id: string }[]; /** In the ledger, but not marked as transfers. */ earlier_payments: number }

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
export const useUpiIds = (accountId: number) => useQuery({ queryKey: ['bank-accounts', accountId, 'upi-ids'], queryFn: () => api<UpiIds>('GET', `/bank-accounts/${accountId}/upi-ids`) })
export const useCategories = () => useQuery({ queryKey: ['categories'], queryFn: () => api<Category[]>('GET', '/categories') })

type Change = { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: unknown }

export type Merchant = {
  id: number
  name: string
  kind: 'shop' | 'person'
  category: { id: number; name: string } | null
  bank_names: string[]
  transactions_count: number
}

export type Rule = {
  id: number
  value: string
  operator: 'contains' | 'starts_word'
  category: { id: number; name: string; is_archived: boolean }
  is_active: boolean
}

export const useMerchants = (search: string, page: number) =>
  useQuery({
    queryKey: ['merchants', search, page],
    queryFn: () => apiPage<Merchant>(`/merchants?${new URLSearchParams({ search, page: String(page) })}`),
    placeholderData: keepPreviousData,
  })

export const useRules = () => useQuery({ queryKey: ['rules'], queryFn: () => api<Rule[]>('GET', '/rules') })

export const useRulePreview = () =>
  useMutation({
    mutationFn: (rule: { value: string; operator: string }) => api<{ count: number; examples: string[] }>('POST', '/rules/preview', rule),
  })

type List = 'bank-accounts' | 'categories' | 'merchants' | 'recurring' | 'rules' | 'tags'

/** Other lists that show something from this one. A statement waiting for review follows all of them. */
const alsoChanged: Record<List, string[]> = {
  'bank-accounts': ['net-worth', 'goals', 'forecast', 'dashboard', 'imports', 'transactions', 'budgets', 'tags', 'reports', 'ledger', 'months', 'recurring'],
  categories: ['merchants', 'rules', 'imports', 'transactions', 'dashboard', 'budgets', 'tags', 'net-worth', 'goals', 'reports'],
  merchants: ['imports', 'transactions', 'recurring', 'dashboard'],
  recurring: ['transactions', 'forecast', 'dashboard'],
  rules: ['imports'],
  tags: ['transactions'],
}

/** Sends one change to a list, then loads the list again. */
export function useChange(list: List) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: Change) => api<unknown>(method, `/${list}${path}`, body),
    onSuccess: () => {
      for (const key of alsoChanged[list]) client.invalidateQueries({ queryKey: [key] })
      return client.invalidateQueries({ queryKey: [list] })
    },
  })
}
