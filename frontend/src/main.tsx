import { MutationCache, QueryCache, QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router'
import App from './App'
import { endSession } from './features/auth/session'
import './index.css'
import { ApiError } from './lib/api'
import { reloadForNewVersion } from './lib/newVersion'
import { applyStartingTheme } from './lib/theme'

applyStartingTheme()
reloadForNewVersion()

// A 401 from any request means the session ended, so go back to the sign-in page.
function onError(error: unknown) {
  if (error instanceof ApiError && error.status === 401) endSession(client)
}

const client: QueryClient = new QueryClient({
  queryCache: new QueryCache({ onError }),
  mutationCache: new MutationCache({ onError }),
  defaultOptions: {
    queries: { retry: (count, error) => count < 2 && error instanceof ApiError && (error.status === 0 || error.status >= 500) },
  },
})

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={client}>
      <BrowserRouter>
        <App />
      </BrowserRouter>
    </QueryClientProvider>
  </StrictMode>,
)
