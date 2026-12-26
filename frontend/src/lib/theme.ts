export type Theme = 'light' | 'dark'

// The account remembers the choice. This copy only stops a flash of the wrong colours while the page loads.
const STORAGE_KEY = 'theme'

export function currentTheme(): Theme {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

export function applyTheme(theme: Theme): void {
  document.documentElement.dataset.theme = theme
  localStorage.setItem(STORAGE_KEY, theme)
}

export function applyStartingTheme(): void {
  const stored = localStorage.getItem(STORAGE_KEY)
  const system: Theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
  document.documentElement.dataset.theme = stored === 'dark' || stored === 'light' ? stored : system
}

export function forgetTheme(): void {
  localStorage.removeItem(STORAGE_KEY)
}
