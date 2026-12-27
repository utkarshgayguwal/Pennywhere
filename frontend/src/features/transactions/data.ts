import { keepPreviousData, useMutation, useQuery, useQueryClient, type QueryClient } from '@tanstack/react-query'
import { api, apiPage } from '../../lib/api'
import type { Frequency } from '../recurring/data'

/** A row of a bank statement. */
export type Transaction = {
  id: number
  by_hand: false
  date: string
  narration: string
  direction: 'in' | 'out'
  amount: string
  account: { id: number; nickname: string }
  page: number
  category: { id: number; name: string }
  tags: { id: number; name: string }[]
  /** How a split payment is divided. Empty for any other, and its category is then the first part. */
  parts: { category: { id: number; name: string }; amount: string }[]
  is_transfer: boolean
  is_matched: boolean
  /** What the user had added by hand about this payment. */
  entry: { id: number; description: string } | null
  /** The same, when it was several entries. */
  grouped_entries: { id: number; description: string; amount: string }[]
  can_repeat: boolean
  repeats: Frequency | null
  merchant: { id: number; name: string; remembered_category_id: number | null } | null
}

/** A payment the user added. Its account is one of the ledger, because cash is no bank account. */
export type Entry = {
  id: number
  by_hand: true
  date: string
  narration: string
  direction: 'in' | 'out'
  amount: string
  account: { id: number; nickname: string }
  category: { id: number; name: string }
  tags: { id: number; name: string }[]
  /** Only a bank payment can turn up in a statement. */
  is_bank_payment: boolean
  look_alikes: { id: number; date: string; narration: string; account: string }[]
  /** Other entries that together with this one add up to a bank row. */
  group: EntryGroup | null
}

/** A bank row, with entries added by hand that can be parts of it. */
export type EntryGroup = {
  id: number
  date: string
  narration: string
  account: string
  amount: string
  entries: { id: number; date: string; description: string; amount: string }[]
}

/** The filters live in the address bar, so a filtered list can be linked to, bookmarked and gone back to. */
export const filterNames = [
  'search', 'from', 'to', 'account_id', 'category_id', 'merchant_id', 'tag_id', 'kind', 'by_hand', 'transfers', 'needs_review', 'direction', 'min_amount', 'max_amount', 'sort', 'page',
] as const

export type FilterName = (typeof filterNames)[number]

/** What the address says that this screen understands. */
export const knownFilters = (params: URLSearchParams) =>
  new URLSearchParams([...params].filter(([name, value]) => value !== '' && (filterNames as readonly string[]).includes(name)))

export function useTransactions(params: URLSearchParams) {
  const known = knownFilters(params)
  const query = known.toString()
  return useQuery({
    queryKey: ['transactions', query],
    queryFn: () => apiPage<Transaction | Entry, { money_in: string; money_out: string }>(`/transactions?${query}`),
    placeholderData: keepPreviousData,
  })
}

/** Everything that adds up or lists what a transaction is filed under. */
export function reload(client: QueryClient) {
  for (const key of ['merchants', 'imports', 'recurring', 'dashboard', 'budgets', 'tags', 'ledger', 'months', 'net-worth', 'goals', 'people', 'forecast', 'reports']) client.invalidateQueries({ queryKey: [key] })
  return client.invalidateQueries({ queryKey: ['transactions'] })
}

/** Without an account, the transaction is no transfer after all. */
export function useTransfer() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ id, accountId }: { id: number; accountId?: number }) =>
      accountId === undefined
        ? api<unknown>('DELETE', `/transactions/${id}/transfer`)
        : api<unknown>('POST', `/transactions/${id}/transfer`, { bank_account_id: accountId }),
    onSuccess: () => reload(client),
  })
}

type Split = { id: number; parts: { category_id: number; amount: string }[] }

/** One part puts the payment under one category again. */
export function useSplit() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ id, parts }: Split) => api<unknown>('PUT', `/transactions/${id}/split`, { parts }),
    onSuccess: () => reload(client),
  })
}

type EntryBody = Pick<Entry, 'direction' | 'amount' | 'date'> & { description: string; account_id: number | undefined; category_id: number }

export function useSaveEntry() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ id, body }: { id?: number; body: EntryBody }) =>
      id === undefined ? api<Entry>('POST', '/entries', body) : api<Entry>('PATCH', `/entries/${id}`, body),
    onSuccess: () => reload(client),
  })
}

export function useDeleteEntry() {
  const client = useQueryClient()
  return useMutation({ mutationFn: (id: number) => api<void>('DELETE', `/entries/${id}`), onSuccess: () => reload(client) })
}

/** Without a bank row, the entry and the row it had are two payments again. */
export function useMatch() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ entryId, rowId }: { entryId: number; rowId?: number }) =>
      rowId === undefined
        ? api<unknown>('DELETE', `/entries/${entryId}/match`)
        : api<unknown>('POST', `/entries/${entryId}/match`, { transaction_id: rowId }),
    onSuccess: () => reload(client),
  })
}

export type Different = { rowId: number; entryIds: number[] }

/** Entries that are not a bank row, so that the app stops asking. No amount changes. */
export function useDifferent() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ rowId, entryIds, undo }: Different & { undo?: boolean }) => api<unknown>(undo ? 'DELETE' : 'POST', `/transactions/${rowId}/different`, { entry_ids: entryIds }),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['imports'] })
      return client.invalidateQueries({ queryKey: ['transactions'] })
    },
  })
}

/** The bank rows an entry can be a part of. */
export const useGroups = (entryId: number) =>
  useQuery({ queryKey: ['entry-groups', entryId], queryFn: () => api<EntryGroup[]>('GET', `/entries/${entryId}/groups`), gcTime: 0 })

/** Without entries, those that the bank row was made of are payments of their own again. */
export function useGroup() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ rowId, entryIds }: { rowId: number; entryIds?: number[] }) =>
      entryIds === undefined
        ? api<unknown>('DELETE', `/transactions/${rowId}/entries`)
        : api<unknown>('POST', `/transactions/${rowId}/entries`, { entry_ids: entryIds }),
    onSuccess: () => reload(client),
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
    onSuccess: () => reload(client),
  })
}
