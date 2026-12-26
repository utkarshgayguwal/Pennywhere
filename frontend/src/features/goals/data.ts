import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type Goal = {
  id: number
  name: string
  account_id: number
  /** Everything in the account that no other goal has. Otherwise only the amounts in "savings". */
  counts_all: boolean
  target_amount: string
  target_date: string | null
  saved: string
  left: string
  saved_percent: number
  /** "open" has no date, or nothing to compare with yet. */
  status: 'reached' | 'late' | 'on_track' | 'behind' | 'open'
  needed_per_month: string | null
  /** What was really added in a month lately. Below zero when it went down. */
  usual_per_month: string | null
  /** When it is reached at that pace, such as "2026-10". */
  expected_month: string | null
  /** Newest first. Below zero when taken out. */
  savings: { id: number; date: string; amount: string }[]
}

/** "free" is what no goal has set aside, and is below zero when more is set aside than there is. */
export type GoalAccount = { id: number; name: string; amount: string; free: string }

export type Goals = { goals: Goal[]; accounts: GoalAccount[] }

export const useGoals = () => useQuery({ queryKey: ['goals'], queryFn: () => api<Goals>('GET', '/goals') })

export function useChangeGoal() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: object }) => api<unknown>(method, `/goals${path}`, body),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['dashboard'] })
      return client.invalidateQueries({ queryKey: ['goals'] })
    },
  })
}
