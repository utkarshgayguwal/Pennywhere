import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type MonthSummary = {
  month: string
  status: 'open' | 'closed' | 'reopened'
  closed_at: string | null
  has_ended: boolean
}

export type AccountCheck = {
  id: number
  nickname: string
  ledger_balance: string
  bank_balance: string | null
  on_the_way: string
  difference: string | null
  last_row_date: string | null
  gaps: { after: string; before: string; amount: string }[]
  only_in_records: { date: string; description: string; amount: string; by_hand: boolean }[]
}

export type HistoryEntry = {
  id: number
  action:
    | 'month_closed'
    | 'month_reopened'
    | 'category_changed'
    | 'payment_split'
    | 'categories_merged'
    | 'statement_added'
    | 'opening_balance_changed'
    | 'entry_added'
    | 'entry_changed'
    | 'entry_removed'
    | 'entry_matched'
    | 'entry_unmatched'
  changes: { reason?: string; from?: string; to?: string; account?: string; balance?: string; description?: string; amount?: string }
  transaction: { date: string; narration: string; amount: string; direction: 'in' | 'out' } | null
  created_at: string
}

export type Month = MonthSummary & {
  accounts: AccountCheck[]
  needs_review: number
  waiting_statements: number
  history: HistoryEntry[]
}

export const statusNames: Record<MonthSummary['status'], string> = { open: 'Open', closed: 'Closed', reopened: 'Open again' }

export const useMonths = () => useQuery({ queryKey: ['months', 'list'], queryFn: () => api<MonthSummary[]>('GET', '/months') })

// Other screens change what is shown here, so it is loaded again on every visit.
export const useMonth = (month: string) =>
  useQuery({ queryKey: ['months', month], queryFn: () => api<Month>('GET', `/months/${month}`), refetchOnMount: 'always' })

export function useMonthAction(month: string) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ action, reason }: { action: 'close' | 'reopen'; reason?: string }) => api<Month>('POST', `/months/${month}/${action}`, { reason }),
    onSuccess: () => client.invalidateQueries({ queryKey: ['months'] }),
  })
}
