import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type BudgetPeriod = 'month' | 'year'
export type Use = { limit: string; spent: string; left: string; used_percent: number }

export type Budget = Use & {
  category: { id: number; name: string; colour: string | null }
  period: BudgetPeriod
  /** The days its spending is counted for. */
  from: string
  to: string
}

export type Budgets = {
  month: string
  items: Budget[]
  /** Of the monthly limits. */
  total: Use | null
  per_day: string | null
  without_budget: string
  /** Category id => what is spent in a month on average. */
  usual: Record<string, string>
}

export const useBudgets = (month: string) =>
  useQuery({ queryKey: ['budgets', month], queryFn: () => api<Budgets>('GET', `/budgets?month=${month}`), placeholderData: keepPreviousData })

type Change = { categoryId: number; month: string; limit: { amount: string; period: BudgetPeriod } | null }

/** Without a limit, the budget stops from that month on. */
export function useSaveBudget() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ categoryId, month, limit }: Change) =>
      api<Budgets>(limit ? 'PUT' : 'DELETE', `/budgets/${categoryId}`, { month, ...limit }),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['dashboard'] })
      return client.invalidateQueries({ queryKey: ['budgets'] })
    },
  })
}
