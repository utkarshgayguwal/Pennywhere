/**
 * Amounts are strings such as "150000.50" and stay strings. Never pass one to Number().
 */
export function formatRupees(amount: string): string {
  const negative = amount.startsWith('-')
  const [whole, paise = ''] = amount.replace('-', '').split('.')
  const lastThree = whole.slice(-3)
  const rest = whole.slice(0, -3).replace(/\B(?=(\d{2})+$)/g, ',')

  return `${negative ? '-' : ''}₹${rest ? `${rest},` : ''}${lastThree}.${paise.padEnd(2, '0')}`
}

/** Removes what people naturally type or paste around an amount: spaces, commas and the rupee sign. */
export function cleanAmount(input: string): string {
  return input.replace(/[\s,₹]/g, '')
}
