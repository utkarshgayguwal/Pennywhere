import { cleanAmount, formatRupees, shortRupees } from './money'

test.each([
  ['0.00', '₹0.00'],
  ['450.00', '₹450.00'],
  ['1500.50', '₹1,500.50'],
  ['150000.50', '₹1,50,000.50'],
  ['12345678.90', '₹1,23,45,678.90'],
  ['-150000.00', '-₹1,50,000.00'],
  ['9999999999999.99', '₹99,99,99,99,99,999.99'],
])('formats %s as %s', (amount, expected) => {
  expect(formatRupees(amount)).toBe(expected)
})

test('cleans a pasted amount without changing its digits', () => {
  expect(cleanAmount(' ₹1,50,000.50 ')).toBe('150000.50')
})

describe('shortRupees', () => {
  it.each([
    [0, '₹0'],
    [2500, '₹2,500'],
    [50000, '₹50K'],
    [150000, '₹1.5L'],
    [20000000, '₹2Cr'],
    [-150000, '-₹1.5L'],
  ])('%d becomes %s', (value, label) => {
    expect(shortRupees(value)).toBe(label)
  })
})
