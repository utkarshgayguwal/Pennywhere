import {
  browserSupportsWebAuthn,
  startAuthentication,
  startRegistration,
  type PublicKeyCredentialCreationOptionsJSON,
  type PublicKeyCredentialRequestOptionsJSON,
} from '@simplewebauthn/browser'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from '../../lib/api'
import { isDesktop } from '../../lib/desktop'
import { useStartSession, type User } from '../auth/session'

export type Passkey = {
  id: number
  name: string
  /** Such as "Google Password Manager". Null when the device doesn't say. */
  kept_in: string | null
  created_at: string
  last_used_at: string | null
}

const key = ['passkeys']

/** False in the desktop app, in an old browser, and on a page without https unless it is localhost. */
export const canUsePasskeys = () => !isDesktop && browserSupportsWebAuthn()

export const usePasskeys = () => useQuery({ queryKey: key, queryFn: () => api<Passkey[]>('GET', '/passkeys') })

/** The device says only little about why it stopped, and says it in English for developers. */
export function passkeyProblem(error: unknown): string | null {
  if (!error) return null
  if (error instanceof ApiError) return error.errors.credential?.[0] ?? (Object.keys(error.errors).length ? null : error.message)
  const name = error instanceof Error ? error.name : ''
  if (name === 'InvalidStateError') return 'This device already has a passkey for your account.'
  if (name === 'SecurityError') return 'Passkeys don’t work at this address. Open the app at its usual address.'
  if (name === 'NotAllowedError' || name === 'AbortError') return 'No passkey was used. It was cancelled, or it took too long.'
  return 'The passkey did not work on this device. Please try again.'
}

export function usePasskeySignIn() {
  const start = useStartSession()
  return useMutation({
    mutationFn: async (remember: boolean) => {
      const optionsJSON = await api<PublicKeyCredentialRequestOptionsJSON>('POST', '/login/passkey/options')
      return api<User>('POST', '/login/passkey', { credential: await startAuthentication({ optionsJSON }), remember })
    },
    onSuccess: start,
  })
}

export function useAddPasskey() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: async ({ name, password }: { name: string; password: string }) => {
      const optionsJSON = await api<PublicKeyCredentialCreationOptionsJSON>('POST', '/passkeys/options', { password })
      return api<Passkey>('POST', '/passkeys', { name, credential: await startRegistration({ optionsJSON }) })
    },
    onSuccess: () => client.invalidateQueries({ queryKey: key }),
  })
}

export function useChangePasskey() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ id, name }: { id: number; name?: string }) => api<unknown>(name === undefined ? 'DELETE' : 'PATCH', `/passkeys/${id}`, name === undefined ? undefined : { name }),
    onSuccess: () => client.invalidateQueries({ queryKey: key }),
  })
}

/** A first idea for the name of a new passkey. */
export function deviceName(agent = navigator.userAgent): string {
  const known: [RegExp, string][] = [
    [/iPhone/, 'iPhone'],
    [/iPad/, 'iPad'],
    [/Android/, 'Android phone'],
    [/Windows/, 'Windows computer'],
    [/Mac OS/, 'Mac'],
    [/Linux/, 'Linux computer'],
  ]
  return known.find(([sign]) => sign.test(agent))?.[1] ?? 'This device'
}
