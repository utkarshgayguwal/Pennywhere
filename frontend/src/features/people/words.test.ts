import { expect, test } from 'vitest'
import { balanceText } from './words'

test('a balance says who owes whom', () => {
  expect(balanceText('1500.00')).toBe('Owes you ₹1,500.00')
  expect(balanceText('-250.50')).toBe('You owe ₹250.50')
  expect(balanceText('0.00')).toBe('Settled')
})
