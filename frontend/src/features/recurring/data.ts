import { useQuery } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'
import type { Period } from '../../lib/period'

export type Kind = 'investment' | 'emi' | 'subscription' | 'recharge' | 'bill' | 'other'
export type Frequency = 'weekly' | 'every_28_days' | 'monthly' | 'every_84_days' | 'quarterly' | 'half_yearly' | 'yearly'
export type Status = 'suggested' | 'active' | 'dismissed' | 'ended'

export type RecurringItem = {
  id: number
  merchant: { id: number; name: string }
  kind: Kind
  frequency: Frequency
  status: Status
  amount: string
  monthly_amount: string
  price_rise: string | null
  payments_count: number
  last_date: string
  next_date: string
  missed_date: string | null
}

export type CalendarEntry = { item_id: number; name: string; date: string; amount: string; is_paid: boolean }

export const kindNames: Record<Kind, string> = {
  investment: 'SIPs and investments',
  emi: 'EMIs',
  subscription: 'Subscriptions',
  recharge: 'Recharges and internet',
  bill: 'Rent, bills and insurance',
  other: 'Other',
}

export const frequencyNames: Record<Frequency, string> = {
  weekly: 'Every week',
  every_28_days: 'Every 28 days',
  monthly: 'Every month',
  every_84_days: 'Every 84 days',
  quarterly: 'Every 3 months',
  half_yearly: 'Every 6 months',
  yearly: 'Every year',
}

export const useRecurring = () => useQuery({ queryKey: ['recurring', 'list'], queryFn: () => apiPage<RecurringItem, { monthly_total: string }>('/recurring') })

export const useCalendar = ({ from, to }: Period) =>
  useQuery({
    queryKey: ['recurring', 'calendar', from, to],
    queryFn: () => api<CalendarEntry[]>('GET', `/recurring/calendar?${new URLSearchParams({ from, to })}`),
  })
