import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { api } from '../../lib/api'

type Filters = Record<string, string>
type Span = { from: string | null; to: string | null; is_running: boolean }

export type Line = Span & {
  /** Null when the question is about everything that was spent, earned or invested. */
  name: string | null
  verb: 'spent' | 'earned' | 'invested' | 'paid' | 'received'
  amount: string
  money_in: string
  money_out: string
  /** Whether money that came back is already taken off the amount. */
  is_net: boolean
  filters: Filters
}

export type Understood = { is_understood: true; filters: Filters; records_until: string | null } & (
  | { shape: 'amount' | 'compare'; lines: Line[]; difference: string | null }
  | ({ shape: 'top'; top_of: 'categories' | 'payees'; items: { name: string; amount: string; filters: Filters }[]; spent: string } & Span)
)

export type Answer = Understood | { is_understood: false; reason: string; suggestions: string[]; filters: Filters }

/** Below "dashboard", so that every change that moves the dashboard's numbers asks again too. */
const load = (question: string) => ({
  queryKey: ['dashboard', 'question', question],
  queryFn: () => api<Answer>('GET', `/questions?${new URLSearchParams({ ask: question })}`),
})

export const useAnswer = (question: string) => useQuery({ ...load(question), enabled: question !== '' })

/** The transactions screen with the payments an answer is about. The question stays in the address, so the answer stays too. */
export const listWith = (question: string, filters: Filters) => `/transactions?${new URLSearchParams({ ...filters, ask: question })}`

/** Asks, and opens the list with the same filters below the answer. */
export function useAsk() {
  const client = useQueryClient()
  const navigate = useNavigate()
  return useMutation({
    mutationFn: (question: string) => client.fetchQuery({ ...load(question), staleTime: 0 }),
    // Without an answer the list keeps to no filter: a half-understood one would be a guess.
    onSuccess: (answer, question) => navigate(listWith(question, answer.is_understood ? answer.filters : {})),
  })
}
