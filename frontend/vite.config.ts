import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

const backend = 'http://localhost:8000'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    port: 5173,
    strictPort: true,
    // The browser only ever talks to this origin, so sign-in cookies stay first-party.
    proxy: { '/api': backend, '/sanctum': backend },
  },
  test: { environment: 'jsdom', globals: true },
})
