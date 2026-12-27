import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'
import type { Period } from '../../lib/period'
import type { Scope } from '../access/data'

export type Health = {
  recent_days: number
  users: { total: number; new: number; signed_in: number }
  imports: { confirmed: number; waiting_for_review: number; stuck: number; failed: number }
  banks: { name: string; confirmed: number; failed: number }[]
  failures: { id: number; bank: string; reason: string; failed_at: string }[]
}

export type UserSummary = {
  id: number
  name: string
  email: string
  status: 'active' | 'suspended'
  is_admin: boolean
  joined_at: string
  last_login_at: string | null
  accounts_count: number
  imports_count: number
  last_import_at: string | null
  failures_count: number
  /** What you asked of this user, and may see now. */
  access: { id: number; status: 'waiting' | 'active'; scope: Scope; expires_at: string | null }[]
}

export type MonthRow = { name: string; amounts: (string | null)[]; total: string }
type Sums = Omit<MonthRow, 'name'>

export type AllUserTotals = Sums & { least_users: number; months: string[]; categories: MonthRow[] }

type Shared = { name: string; scope: Scope; expires_at: string }
export type UserTotals = Shared & { months: string[]; earned: Sums; spent: Sums; invested: Sums; categories: MonthRow[] }

/** Without the bank's text or a person's name: the server leaves them out. */
export type SharedTransaction = {
  id: string
  date: string
  direction: 'in' | 'out'
  amount: string
  payee: string | null
  by_hand: boolean
  parts: { category: string; amount: string }[]
}

export const useHealth = () => useQuery({ queryKey: ['admin', 'health'], queryFn: () => api<Health>('GET', '/admin/health') })

export const useUsers = (search: string, page: number) =>
  useQuery({
    queryKey: ['admin', 'users', search, page],
    queryFn: () => apiPage<UserSummary>(`/admin/users?${new URLSearchParams({ search, page: String(page) })}`),
    placeholderData: keepPreviousData,
  })

export const useAllUserTotals = (months: number) =>
  useQuery({ queryKey: ['admin', 'totals', months], queryFn: () => api<AllUserTotals>('GET', `/admin/totals?months=${months}`), placeholderData: keepPreviousData })

// The user sees each request as a look, so nothing loads again by itself. And nothing stays behind when the page is left.
const once = { staleTime: Infinity, gcTime: 0, retry: false, refetchOnWindowFocus: false, refetchOnReconnect: false }

export const useUserTotals = (userId: number, period: Period) =>
  useQuery({ queryKey: ['admin', 'user-totals', userId, period], queryFn: () => api<UserTotals>('GET', `/admin/users/${userId}/totals?${new URLSearchParams(period)}`), ...once })

export const useUserTransactions = (userId: number, period: Period, page: number) =>
  useQuery({
    queryKey: ['admin', 'user-transactions', userId, period, page],
    queryFn: () => apiPage<SharedTransaction, Shared>(`/admin/users/${userId}/transactions?${new URLSearchParams({ ...period, page: String(page) })}`),
    ...once,
  })

export function useAsk() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ userId, ...body }: { userId: number; scope: Scope; reason: string }) => api<unknown>('POST', `/admin/users/${userId}/access`, body),
    onSuccess: () => client.invalidateQueries({ queryKey: ['admin', 'users'] }),
  })
}

export function useWithdraw() {
  const client = useQueryClient()
  return useMutation({ mutationFn: (id: number) => api<void>('DELETE', `/admin/access/${id}`), onSettled: () => client.invalidateQueries({ queryKey: ['admin', 'users'] }) })
}

export function useChangeStatus() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ userId, status }: { userId: number; status: UserSummary['status'] }) => api<unknown>('PATCH', `/admin/users/${userId}/status`, { status }),
    onSuccess: () => client.invalidateQueries({ queryKey: ['admin', 'users'] }),
  })
}
