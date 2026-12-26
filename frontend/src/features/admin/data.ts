import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'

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
}

export const useHealth = () => useQuery({ queryKey: ['admin', 'health'], queryFn: () => api<Health>('GET', '/admin/health') })

export const useUsers = (search: string, page: number) =>
  useQuery({
    queryKey: ['admin', 'users', search, page],
    queryFn: () => apiPage<UserSummary>(`/admin/users?${new URLSearchParams({ search, page: String(page) })}`),
    placeholderData: keepPreviousData,
  })
