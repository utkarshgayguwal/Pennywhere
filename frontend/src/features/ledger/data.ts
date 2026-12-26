import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'
import { formatRupees } from '../../lib/money'
import type { Period } from '../../lib/period'

export type AccountType = 'asset' | 'liability' | 'equity' | 'income' | 'expense'

export type TrialBalance = {
  date: string
  accounts: { id: number; code: string | null; name: string; type: AccountType; debit: string | null; credit: string | null }[]
  total_debit: string
  total_credit: string
}

export type LedgerEntry = {
  id: number
  date: string
  description: string
  debit: string
  credit: string
  balance: string
  other_accounts: { id: number; name: string }[]
  statements: { import_id: number; account: string; page: number }[]
}

export type AccountSummary = {
  account: { id: number; name: string; type: AccountType }
  opening: string
  debit: string
  credit: string
  closing: string
}

/** The accountant's word, and what it means here. */
export const typeNames: Record<AccountType, { name: string; meaning: string }> = {
  asset: { name: 'Assets', meaning: 'what you have' },
  liability: { name: 'Liabilities', meaning: 'what you owe' },
  equity: { name: 'Equity', meaning: 'what you had when your records started' },
  income: { name: 'Income', meaning: 'where your money came from' },
  expense: { name: 'Expenses', meaning: 'what you spent it on' },
}

/** "-500.00" becomes "₹500.00 Cr". Accountants write the side of a balance instead of a minus. */
export function formatBalance(balance: string): string {
  if (/^-?0+(\.0+)?$/.test(balance)) return formatRupees('0.00')
  return balance.startsWith('-') ? `${formatRupees(balance.slice(1))} Cr` : `${formatRupees(balance)} Dr`
}

export const useTrialBalance = (date: string) =>
  useQuery({
    queryKey: ['ledger', 'trial-balance', date],
    queryFn: () => api<TrialBalance>('GET', `/ledger/trial-balance?${new URLSearchParams({ date })}`),
    placeholderData: keepPreviousData,
  })

export const useLedgerAccount = (id: string, { from, to }: Period, page: number) =>
  useQuery({
    queryKey: ['ledger', 'account', id, from, to, page],
    queryFn: () => apiPage<LedgerEntry, AccountSummary>(`/ledger/accounts/${id}?${new URLSearchParams({ from, to, page: String(page) })}`),
  })
