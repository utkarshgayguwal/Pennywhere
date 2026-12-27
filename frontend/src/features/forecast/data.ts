import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type Direction = 'in' | 'out'

/** Why there is no forecast. */
export type Problem = 'no_records' | 'old_records' | 'too_short'

export type ForecastMonth = {
  month: string
  /** The records show a part of it, so the sums are what is still to come. */
  is_rest: boolean
  in: string
  recurring: string
  other: string
  /** What the bank accounts will probably hold at its end. */
  end: string
  planned: { name: string; direction: Direction; amount: string }[]
}

export type Planned = { id: number; name: string; direction: Direction; amount: string; month: string; is_monthly: boolean; is_over: boolean }

export type Forecast = {
  problem: Problem | null
  known_until: string | null
  now: string
  usual: { months: string[]; in: string; other: string } | null
  past: { month: string; end: string }[]
  months: ForecastMonth[]
  runs_out: string | null
  planned: Planned[]
}

export const useForecast = (months: number) =>
  useQuery({ queryKey: ['forecast', months], queryFn: () => api<Forecast>('GET', `/forecast?months=${months}`), placeholderData: keepPreviousData })

export function useChangePlanned() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: object }) => api<unknown>(method, `/forecast/planned${path}`, body),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['dashboard'] })
      return client.invalidateQueries({ queryKey: ['forecast'] })
    },
  })
}
