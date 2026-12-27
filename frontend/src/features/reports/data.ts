import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { Range } from '../../components/usePeriod'
import { api } from '../../lib/api'
import { today, type Period } from '../../lib/period'
import { withDates } from './movingDates'
import type { CategoryKind } from '../settings/data'

export type FlowKind = 'income' | 'refund' | 'withdrawn' | 'borrowed' | 'savings' | 'spending' | 'invested' | 'paid_back' | 'returned' | 'from_people' | 'to_people' | 'kept'

/** Without an id and a name for money that stays, or was there before. */
export type Flow = { id: number | null; name: string | null; kind: FlowKind; amount: string }
export type MoneyFlow = { total: string; in: Flow[]; out: Flow[] }

type Row = { amounts: string[]; total: string; average: string }
export type CategoryRow = Row & { id: number; name: string }
export type CategoryReport = Row & { months: string[]; categories: CategoryRow[] }

export type Screen = 'transactions' | 'money_flow' | 'categories'
export type SavedView = { id: number; screen: Screen; name: string; filters: Record<string, string> }

const paths: Record<Screen, string> = { transactions: '/transactions', money_flow: '/reports/money-flow', categories: '/reports/categories' }

/** The reports work out their dates themselves. */
export const addressOf = ({ screen, filters }: Pick<SavedView, 'screen' | 'filters'>, now = today()) =>
  `${paths[screen]}?${new URLSearchParams(screen === 'transactions' ? withDates(filters, now) : filters)}`

/** A month, quarter or year is saved without its dates, so that the report opens with the current one. */
export const periodFilters = (range: Range, period: Period): Record<string, string> => (range === 'custom' ? { range, ...period } : { range })

/** What to call a flow. Money can also go the unusual way, such as a refund for something bought before. */
export function flowName({ kind, name }: Flow): string {
  switch (kind) {
    case 'refund':
      return `Refunds: ${name}`
    case 'withdrawn':
      return `Taken out of ${name}`
    case 'borrowed':
      return `Borrowed: ${name}`
    case 'savings':
      return 'Money you already had'
    case 'invested':
      return `Invested: ${name}`
    case 'paid_back':
      return `Paid back: ${name}`
    case 'returned':
      return `Given back: ${name}`
    case 'from_people':
      return 'Got back or borrowed'
    case 'to_people':
      return 'Lent or given back'
    case 'kept':
      return 'Left over'
    default:
      return name ?? ''
  }
}

export const useMoneyFlow = (period: Period) =>
  useQuery({
    queryKey: ['reports', 'money-flow', period],
    queryFn: () => api<MoneyFlow>('GET', `/reports/money-flow?${new URLSearchParams(period)}`),
    placeholderData: keepPreviousData,
  })

export const categoryQuery = (period: Period, kind: CategoryKind) => new URLSearchParams({ ...period, kind }).toString()

export const useCategoryReport = (period: Period, kind: CategoryKind) =>
  useQuery({
    queryKey: ['reports', 'categories', period, kind],
    queryFn: () => api<CategoryReport>('GET', `/reports/categories?${categoryQuery(period, kind)}`),
    placeholderData: keepPreviousData,
  })

export const useSavedViews = () => useQuery({ queryKey: ['saved-views'], queryFn: () => api<SavedView[]>('GET', '/saved-views') })

export function useSaveView() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (view: Omit<SavedView, 'id'>) => api<SavedView>('POST', '/saved-views', view),
    onSuccess: () => client.invalidateQueries({ queryKey: ['saved-views'] }),
  })
}

export function useDeleteView() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (id: number) => api<void>('DELETE', `/saved-views/${id}`),
    onSuccess: () => client.invalidateQueries({ queryKey: ['saved-views'] }),
  })
}
