export type Theme = 'light' | 'dark'

// The account remembers the choice. This copy only stops a flash of the wrong colours while the page loads.
const STORAGE_KEY = 'theme'

export function currentTheme(): Theme {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

function show(theme: Theme): void {
  document.documentElement.dataset.theme = theme
  const page = getComputedStyle(document.documentElement).getPropertyValue('--page').trim()
  if (page) document.querySelector('meta[name="theme-color"]')?.setAttribute('content', page)
}

export function applyTheme(theme: Theme): void {
  show(theme)
  localStorage.setItem(STORAGE_KEY, theme)
}

export function applyStartingTheme(): void {
  const stored = localStorage.getItem(STORAGE_KEY)
  const system: Theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
  show(stored === 'dark' || stored === 'light' ? stored : system)
}

export function forgetTheme(): void {
  localStorage.removeItem(STORAGE_KEY)
}
