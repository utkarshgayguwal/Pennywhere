import { defineConfig, devices } from '@playwright/test'

/** Tests a running copy of the app, such as the rehearsal. They create users, so never point them at a real site. */
export default defineConfig({
  testDir: 'e2e',
  testMatch: '*.e2e.ts',
  retries: 0,
  timeout: 60_000,
  reporter: 'list',
  use: {
    baseURL: process.env.SITE_URL ?? 'http://localhost:8090',
    ignoreHTTPSErrors: true,
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'laptop', use: { ...devices['Desktop Chrome'], channel: process.env.BROWSER_CHANNEL } },
    { name: 'phone', use: { ...devices['Pixel 7'], channel: process.env.BROWSER_CHANNEL } },
  ],
})
