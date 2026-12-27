import { expect, test } from 'vitest'
import { balanceText, paymentNote } from './words'

test('a balance says who owes whom', () => {
  expect(balanceText('1500.00')).toBe('Owes you ₹1,500.00')
  expect(balanceText('-250.50')).toBe('You owe ₹250.50')
  expect(balanceText('0.00')).toBe('Settled')
})

test('a payment without a note says what happened', () => {
  expect(paymentNote('given', 'Asha')).toBe('Given to Asha')
  expect(paymentNote('received', 'Asha')).toBe('Received from Asha')
  expect(paymentNote('paid_for_me', 'Asha')).toBe('Paid by Asha')
})
