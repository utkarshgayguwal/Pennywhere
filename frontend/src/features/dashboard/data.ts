import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'
import type { DateRange, Period } from '../../lib/period'

export type WidgetType = 'spent' | 'earned' | 'invested' | 'free_to_spend' | 'fixed_outflow' | 'budgets' | 'goals' | 'net_worth' | 'loans' | 'people' | 'forecast' | 'alerts' | 'money_story' | 'months' | 'categories' | 'needs_review'
export type WidgetSize = 'small' | 'medium' | 'large'
export type WidgetPlace = { type: WidgetType; size: WidgetSize }
export type Dashboard = { date_range: DateRange; widgets: WidgetPlace[] }

const layoutKey = ['dashboard', 'layout']

export const useDashboard = () => useQuery({ queryKey: layoutKey, queryFn: () => api<Dashboard>('GET', '/dashboard') })

export function useSaveDashboard() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (changes: Partial<Dashboard>) => api<Dashboard>('PATCH', '/dashboard', changes),
    onSuccess: (saved) => client.setQueryData(layoutKey, saved),
  })
}

/** What one block shows for a period. */
export const useWidget = <T>(type: WidgetType, { from, to }: Period) =>
  useQuery({
    queryKey: ['dashboard', 'widget', type, from, to],
    queryFn: () => api<T>('GET', `/dashboard/widgets/${type}?${new URLSearchParams({ from, to })}`),
    placeholderData: keepPreviousData,
  })
