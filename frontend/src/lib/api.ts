export type FieldErrors = Record<string, string[]>

type Reply<T> = {
  success: boolean
  message: string
  data: T
  errors: FieldErrors | null
}

export class ApiError extends Error {
  readonly status: number
  readonly errors: FieldErrors

  constructor(status: number, message: string, errors: FieldErrors | null = null) {
    super(message)
    this.status = status
    this.errors = errors ?? {}
  }
}

type Method = 'GET' | 'POST' | 'PATCH' | 'DELETE'

function csrfToken(): string | null {
  const cookie = document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='))
  return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : null
}

async function refreshCsrfToken(): Promise<void> {
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' })
}

function send(method: Method, path: string, body?: unknown): Promise<Response> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  const token = csrfToken()
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  if (method !== 'GET' && token) headers['X-XSRF-TOKEN'] = token

  return fetch(`/api${path}`, {
    method,
    headers,
    credentials: 'same-origin',
    body: body === undefined ? undefined : JSON.stringify(body),
  })
}

export async function api<T>(method: Method, path: string, body?: unknown): Promise<T> {
  let response: Response
  try {
    if (method !== 'GET' && !csrfToken()) await refreshCsrfToken()
    response = await send(method, path, body)

    // 419 means the CSRF token went stale. Nothing was saved, so one retry is safe.
    if (response.status === 419) {
      await refreshCsrfToken()
      response = await send(method, path, body)
    }
  } catch {
    throw new ApiError(0, 'Could not reach the server. Check that it is running, then try again.')
  }

  if (response.status === 204) return undefined as T

  const reply = (await response.json().catch(() => null)) as Reply<T> | null
  if (!response.ok || !reply) {
    throw new ApiError(response.status, reply?.message ?? 'Something went wrong. Please try again.', reply?.errors)
  }
  return reply.data
}

export function fieldError(error: unknown, field: string): string | undefined {
  return error instanceof ApiError ? error.errors[field]?.[0] : undefined
}
