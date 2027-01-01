import { reloadForNewVersion } from './newVersion'

it('loads the page again when a file of the old version is gone, but only once a minute', () => {
  vi.useFakeTimers({ now: new Date('2027-01-01T10:00:00Z') })
  const reload = vi.fn()
  reloadForNewVersion(reload)
  const missing = () => window.dispatchEvent(new Event('vite:preloadError', { cancelable: true }))

  // "false" means that the error is dealt with, so the app doesn't show it.
  expect(missing()).toBe(false)
  expect(reload).toHaveBeenCalledTimes(1)

  expect(missing()).toBe(true)
  expect(reload).toHaveBeenCalledTimes(1)

  vi.advanceTimersByTime(61_000)
  missing()
  expect(reload).toHaveBeenCalledTimes(2)
  vi.useRealTimers()
})
