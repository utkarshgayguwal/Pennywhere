import { expect, test } from 'vitest'
import { formatBalance } from './data'

test('a balance shows its side instead of a minus', () => {
  expect(formatBalance('150000.50')).toBe('₹1,50,000.50 Dr')
  expect(formatBalance('-500.00')).toBe('₹500.00 Cr')
  expect(formatBalance('0.00')).toBe('₹0.00')
})
