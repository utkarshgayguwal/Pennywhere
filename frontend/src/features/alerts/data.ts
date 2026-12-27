import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

type Facts = {
  low_balance: { month: string; amount: string }
  payment_due: { name: string; date: string; amount: string }
  budget: { name: string; month: string; period: 'month' | 'year'; used_percent: number; limit: string; over: string | null }
  /** The bank does not always name the shop or person. */
  large_payment: { name: string | null; date: string; amount: string }
  price_rise: { name: string; date: string; amount: string; rise: string }
  missed_payment: { name: string; date: string }
  goal_behind: { name: string; date: string; left: string; needed_per_month: string | null }
  old_statement: { name: string; date: string }
}

export type AlertType = keyof Facts
/** What an alert says. Its words are in words.ts. */
export type AlertContent = { [Type in AlertType]: { type: Type; facts: Facts[Type] } }[AlertType]
export type Alert = AlertContent & { key: string; is_read: boolean }
/** The limit is in rupees, days or percent. Null when there is nothing to choose. */
export type AlertRule = { type: AlertType; is_active: boolean; limit: string | null }

// Below "dashboard", so that everything that changes the dashboard also looks for alerts again.
const alertsKey = ['dashboard', 'alerts']

/** Also loaded for the menu, which shows how many are not read. */
export const useAlerts = () => useQuery({ queryKey: alertsKey, queryFn: () => api<{ alerts: Alert[]; rules: AlertRule[] }>('GET', '/alerts') })

export function useReadAlerts() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (keys: string[]) => api<unknown>('POST', '/alerts/read', { keys }),
    onSuccess: () => client.invalidateQueries({ queryKey: ['dashboard'] }),
  })
}

export function useSaveAlertRule() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ type, ...body }: AlertRule) => api<unknown>('PUT', `/alerts/rules/${type}`, body),
    onSuccess: () => client.invalidateQueries({ queryKey: ['dashboard'] }),
  })
}
