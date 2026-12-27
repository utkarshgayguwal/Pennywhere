import { useMutation, useQuery, useQueryClient, type QueryClient } from '@tanstack/react-query'
import { api, ApiError } from '../../lib/api'
import { applyTheme, forgetTheme, type Theme } from '../../lib/theme'

export type User = {
  id: number
  name: string
  email: string
  is_email_confirmed: boolean
  roles: string[]
  settings: { theme?: Theme }
}

/** Only decides what the menu shows. The server checks the role on every admin request. */
export const isAdmin = (user: User) => user.roles.includes('admin')

export const userKey = ['user']

/**
 * Shows the sign-in page and drops everything the user had loaded, so the next person on this computer never sees it.
 */
export function endSession(client: QueryClient): void {
  client.setQueryData(userKey, null)
  client.removeQueries({ predicate: (query) => query.queryKey[0] !== userKey[0] })
}

async function fetchUser(): Promise<User | null> {
  try {
    const user = await api<User>('GET', '/user')
    if (user.settings.theme) applyTheme(user.settings.theme)
    return user
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null
    throw error
  }
}

export function useUser() {
  return useQuery({ queryKey: userKey, queryFn: fetchUser, staleTime: Infinity })
}

/** Opens the app for someone the server has just let in. */
export function useStartSession() {
  const client = useQueryClient()
  return (user: User) => {
    if (user.settings.theme) applyTheme(user.settings.theme)
    client.setQueryData(userKey, user)
  }
}

export function useSignIn(path: '/login' | '/register') {
  const start = useStartSession()
  return useMutation({
    mutationFn: (values: Record<string, unknown>) => api<User>('POST', path, values),
    onSuccess: start,
  })
}

export function useSignOut() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: () => api<void>('POST', '/logout'),
    onSuccess: () => {
      forgetTheme()
      endSession(client)
    },
  })
}
