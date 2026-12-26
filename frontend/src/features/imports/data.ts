import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, apiPage, type Page } from '../../lib/api'

export type ImportStatus = 'processing' | 'ready' | 'failed' | 'confirmed'

export type StatementImport = {
  id: number
  account: { id: number; nickname: string }
  status: ImportStatus
  period_start: string | null
  period_end: string | null
  opening_balance: string | null
  closing_balance: string | null
  balance_breaks: { date: string; page: number; expected: string; actual: string }[]
  new_rows: number
  duplicate_rows: number
  error_message: string | null
}

export type ImportDetail = StatementImport & {
  sets_opening_balance: boolean
  gap: { previous_closing_balance: string } | null
}

export type ImportRow = {
  id: number
  date: string
  narration: string
  direction: 'in' | 'out'
  amount: string
  balance_after: string
  page: number
  category: { id: number; name: string }
  category_source: 'none' | 'user' | 'refund' | 'transfer' | 'merchant' | 'rule'
  merchant: { name: string; remembered_category_id: number | null } | null
}

const listKey = ['imports']
const importKey = (id: string) => ['imports', id]

export const useImports = (page: number) =>
  useQuery({ queryKey: [...listKey, 'list', page], queryFn: () => apiPage<StatementImport>(`/imports?page=${page}`), placeholderData: keepPreviousData })

/** Asks again every second while the statement is still being read. */
export const useImport = (id: string) =>
  useQuery({
    queryKey: importKey(id),
    queryFn: () => api<ImportDetail>('GET', `/imports/${id}`),
    refetchInterval: (query) => (query.state.data?.status === 'processing' ? 1000 : false),
  })

export const useImportRows = (id: string, page: number, enabled: boolean) =>
  useQuery({
    queryKey: [...importKey(id), 'rows', page],
    queryFn: () => apiPage<ImportRow>(`/imports/${id}/transactions?page=${page}`),
    enabled,
    placeholderData: keepPreviousData,
  })

export function useUpload() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (form: FormData) => api<StatementImport>('POST', '/imports', form),
    onSuccess: () => client.invalidateQueries({ queryKey: listKey }),
  })
}

export function useChooseCategory(importId: string, page: number) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ rowId, categoryId, remember }: { rowId: number; categoryId: number; remember?: boolean }) =>
      api<ImportRow>('PATCH', `/imports/${importId}/transactions/${rowId}`, { category_id: categoryId, remember }),
    onSuccess: (saved) => {
      client.setQueryData<Page<ImportRow>>([...importKey(importId), 'rows', page], (old) =>
        old ? { ...old, items: old.items.map((row) => (row.id === saved.id ? saved : row)) } : old,
      )
      client.invalidateQueries({ queryKey: ['merchants'] })
      // A remembered category also fills the other rows of that shop or person, on any page.
      return client.invalidateQueries({ queryKey: [...importKey(importId), 'rows'] })
    },
  })
}

export function useConfirmImport(id: string) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: () => api<ImportDetail>('POST', `/imports/${id}/confirm`),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: listKey })
      client.invalidateQueries({ queryKey: ['bank-accounts'] })
      client.invalidateQueries({ queryKey: ['transactions'] })
      client.invalidateQueries({ queryKey: ['recurring'] })
      client.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })
}

export function useDiscardImport(id: string) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: () => api<void>('DELETE', `/imports/${id}`),
    onSuccess: () => {
      client.removeQueries({ queryKey: importKey(id) })
      client.invalidateQueries({ queryKey: [...listKey, 'list'] })
    },
  })
}
