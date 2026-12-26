import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type LoanYear = { year: number; paid: string; interest: string; owed: string }

/** From today until it is paid back. "end" is null when nothing is owed. */
export type PayBack = { months: number; end: string | null; interest: string; paid: string; years: LoanYear[] }

/** With extra payments. "once" is what is paid today, never more than is owed. */
export type ExtraPlan = PayBack & { once: string; months_saved: number; interest_saved: string }

export type Loan = {
  id: number
  name: string
  /** What the user typed, and for which day. */
  owed_amount: string
  owed_on: string
  /** Such as "8.500". */
  yearly_rate: string
  emi: string
  emi_day: number
  /** Today, when every EMI since then was paid. */
  owed: string
  next_due: string | null
  next_interest: string
  plan: PayBack
}

/** The totals leave out loans that are paid back. */
export type Loans = { total: string; monthly: string; loans: Loan[] }

export const useLoans = () => useQuery({ queryKey: ['loans'], queryFn: () => api<Loans>('GET', '/loans') })

export function useChangeLoan() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: object }) => api<unknown>(method, `/loans${path}`, body),
    onSuccess: () => {
      client.invalidateQueries({ queryKey: ['dashboard'] })
      return client.invalidateQueries({ queryKey: ['loans'] })
    },
  })
}

/** Only works it out. Nothing is saved. */
export const useExtraPlan = (id: number) =>
  useMutation({ mutationFn: (body: { extra: string | null; once: string | null }) => api<ExtraPlan>('POST', `/loans/${id}/plan`, body) })
