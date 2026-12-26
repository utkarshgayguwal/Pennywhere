/**
 * Amounts are strings such as "150000.50" and stay strings. Never pass one to Number(); chartPoint() is the one exception.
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

/** How long a bar or slice is drawn. Never for an amount that is shown or added up. */
export function chartSize(amount: string): number {
  return Math.max(0, chartPoint(amount))
}

/** How high a point is drawn. Unlike a bar's length, it can be below zero. */
export function chartPoint(amount: string): number {
  return Number(amount)
}

/** A label for a chart's axis, such as "₹50K" or "₹1.5L" (lakh). The chart picks these round values itself. */
export function shortRupees(value: number): string {
  if (value < 0) return `-${shortRupees(-value)}`
  if (value >= 1_00_00_000) return `₹${value / 1_00_00_000}Cr`
  if (value >= 1_00_000) return `₹${value / 1_00_000}L`
  if (value >= 10_000) return `₹${value / 1_000}K`
  return `₹${value.toLocaleString('en-IN')}`
}
