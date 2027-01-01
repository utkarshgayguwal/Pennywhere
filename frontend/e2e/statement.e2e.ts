import { expect, test } from '@playwright/test'

const statement = process.env.STATEMENT ?? 'statement.pdf'

test('a new user imports a statement and finds the payments', async ({ page }, info) => {
  await page.goto('/')
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible()

  await page.goto('/register')
  await page.getByLabel('Name').fill('Asha Sample')
  await page.getByLabel('Email').fill(`asha-${info.project.name}-${Date.now()}@example.test`)
  await page.getByLabel('Password', { exact: true }).fill('made-up-password')
  await page.getByLabel('Password again').fill('made-up-password')
  await page.getByRole('button', { name: 'Create account' }).click()
  await expect(page).toHaveURL('/')

  await page.goto('/settings/accounts')
  await page.getByRole('button', { name: 'Add account' }).click()
  await page.getByLabel('Bank').selectOption({ label: 'State Bank of India' })
  await page.getByLabel('Name').fill('Sample account')
  await page.getByLabel('Opening balance (₹)').fill('10000')
  await page.getByRole('dialog').locator('button[type=submit]').click()
  await expect(page.getByText('Sample account').first()).toBeVisible()

  await page.goto('/imports')
  await page.getByLabel('Account').selectOption({ label: 'Sample account' })
  await page.getByLabel('Statement PDF').setInputFiles(statement)
  await page.locator('form button[type=submit]').click()
  await page.getByRole('button', { name: /Add .*ledger/ }).click({ timeout: 30_000 })

  await page.goto('/transactions')
  await expect(page.getByText('SAMPLE CAFE').first()).toBeVisible()
  await expect(page.getByText('₹250.00').first()).toBeVisible()

  await page.goto('/ledger')
  await expect(page.getByText('₹59,250.00').first()).toBeVisible()
})
