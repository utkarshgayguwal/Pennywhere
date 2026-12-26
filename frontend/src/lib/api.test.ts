import { afterEach, vi } from 'vitest'
import { api, ApiError } from './api'

const reply = (status: number, body: object) => new Response(JSON.stringify(body), { status })

afterEach(() => vi.unstubAllGlobals())

test('retries once with a new token when the old one is stale', async () => {
  document.cookie = 'XSRF-TOKEN=old'
  const fetch = vi
    .fn()
    .mockResolvedValueOnce(reply(419, { success: false, message: 'expired' }))
    .mockImplementationOnce(async () => {
      document.cookie = 'XSRF-TOKEN=new'
      return new Response(null, { status: 204 })
    })
    .mockResolvedValueOnce(reply(200, { success: true, message: 'OK', data: 'saved', errors: null }))
  vi.stubGlobal('fetch', fetch)

  await expect(api('POST', '/thing', {})).resolves.toBe('saved')
  expect(fetch).toHaveBeenCalledTimes(3)
  expect(fetch.mock.calls[2][1].headers['X-XSRF-TOKEN']).toBe('new')
})

test('turns a refused request into an ApiError with its field errors', async () => {
  const errors = { name: ['Required.'] }
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue(reply(422, { success: false, message: 'Check', data: null, errors })))

  const error = await api('GET', '/thing').catch((caught: unknown) => caught)
  expect(error).toBeInstanceOf(ApiError)
  expect(error).toMatchObject({ status: 422, message: 'Check', errors })
})

test('explains when the server cannot be reached', async () => {
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('network')))
  await expect(api('GET', '/thing')).rejects.toMatchObject({ status: 0 })
})
