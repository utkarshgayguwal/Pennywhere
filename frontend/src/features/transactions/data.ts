import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'
import type { Frequency } from '../recurring/data'

export type Transaction = {
  id: number
  date: string
  narration: string
  direction: 'in' | 'out'
  amount: string
  account: { id: number; nickname: string }
  page: number
  category: { id: number; name: string }
  is_transfer: boolean
  can_repeat: boolean
  repeats: Frequency | null
  merchant: { id: number; name: string; remembered_category_id: number | null } | null
}

/** The filters live in the address bar, so a filtered list can be linked to, bookmarked and gone back to. */
export const filterNames = [
  'search', 'from', 'to', 'account_id', 'category_id', 'merchant_id', 'kind', 'needs_review', 'direction', 'min_amount', 'max_amount', 'sort', 'page',
] as const

export type FilterName = (typeof filterNames)[number]

export function useTransactions(params: URLSearchParams) {
  const known = new URLSearchParams([...params].filter(([name, value]) => value !== '' && (filterNames as readonly string[]).includes(name)))
  const query = known.toString()
  return useQuery({
    queryKey: ['transactions', query],
    queryFn: () => apiPage<Transaction, { money_in: string; money_out: string }>(`/transactions?${query}`),
    placeholderData: keepPreviousData,
  })
}

type Choice = { ids: number[]; categoryId: number; remember?: boolean }

export function useRecategorize() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ ids, categoryId, remember }: Choice) =>
      ids.length === 1
        ? api<unknown>('PATCH', `/transactions/${ids[0]}`, { category_id: categoryId, remember })
        : api<unknown>('PATCH', '/transactions', { ids, category_id: categoryId }),
    onSuccess: () => {
      for (const key of ['merchants', 'imports', 'recurring', 'dashboard']) client.invalidateQueries({ queryKey: [key] })
      return client.invalidateQueries({ queryKey: ['transactions'] })
    },
  })
}
