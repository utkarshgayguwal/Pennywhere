export type FieldErrors = Record<string, string[]>

type Reply<T> = {
  success: boolean
  message: string
  data: T
  errors: FieldErrors | null
  meta?: PageMeta
}

export type PageMeta = { current_page: number; last_page: number; per_page: number; total: number }

/** A list can add its own details, such as totals, to the paging ones. */
export type Page<T, Extra = unknown> = { items: T[]; meta: PageMeta & Extra }

export class ApiError extends Error {
  readonly status: number
  readonly errors: FieldErrors

  constructor(status: number, message: string, errors: FieldErrors | null = null) {
    super(message)
    this.status = status
    this.errors = errors ?? {}
  }
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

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
  // The browser sets the type itself for a form, because it has to include the boundary.
  const isForm = body instanceof FormData
  if (body !== undefined && !isForm) headers['Content-Type'] = 'application/json'
  if (method !== 'GET' && token) headers['X-XSRF-TOKEN'] = token

  return fetch(`/api${path}`, {
    method,
    headers,
    credentials: 'same-origin',
    body: isForm ? body : body === undefined ? undefined : JSON.stringify(body),
  })
}

async function request<T>(method: Method, path: string, body?: unknown): Promise<Reply<T> | null> {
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

  if (response.status === 204) return null

  const reply = (await response.json().catch(() => null)) as Reply<T> | null
  if (!response.ok || !reply) {
    throw new ApiError(response.status, reply?.message ?? 'Something went wrong. Please try again.', reply?.errors)
  }
  return reply
}

export async function api<T>(method: Method, path: string, body?: unknown): Promise<T> {
  const reply = await request<T>(method, path, body)
  return reply?.data as T
}

/** Loads one page of a list, together with its paging details. */
export async function apiPage<T, Extra = unknown>(path: string): Promise<Page<T, Extra>> {
  const reply = await request<T[]>('GET', path)
  if (!reply?.meta) throw new ApiError(0, 'The server sent an unexpected reply.')
  return { items: reply.data, meta: reply.meta as PageMeta & Extra }
}

export function fieldError(error: unknown, field: string): string | undefined {
  return error instanceof ApiError ? error.errors[field]?.[0] : undefined
}
