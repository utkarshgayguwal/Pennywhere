const KEY = 'reloaded-for-new-version'
const ONE_MINUTE = 60_000

/**
 * A tab that stays open during a release still asks for the files of the old version. They are gone, so load the page
 * again. At most once a minute, so that a file that is really missing doesn't reload the page for ever.
 */
export function reloadForNewVersion(reload: () => void = () => window.location.reload()): void {
  window.addEventListener('vite:preloadError', (event) => {
    if (Date.now() - Number(sessionStorage.getItem(KEY)) < ONE_MINUTE) return
    sessionStorage.setItem(KEY, String(Date.now()))
    event.preventDefault()
    reload()
  })
}
