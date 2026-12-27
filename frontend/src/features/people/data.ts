import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { reload } from '../transactions/data'

export type Person = {
  id: number
  name: string
  /** Above zero they owe the user, below zero the user owes them. */
  balance: string
  /** The part from before the records start, with the same sign. */
  opening: string
  payments: number
  last_on: string | null
}

export type People = { owed_to_you: string; you_owe: string; people: Person[] }

export const usePeople = () => useQuery({ queryKey: ['people'], queryFn: () => api<People>('GET', '/people') })

export function useChangePerson() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ method, path = '', body }: { method: 'POST' | 'PATCH' | 'DELETE'; path?: string; body?: object }) => api<unknown>(method, `/people${path}`, body),
    onSuccess: () => {
      // A person is something to file payments under too.
      client.invalidateQueries({ queryKey: ['categories'] })
      return reload(client)
    },
  })
}
