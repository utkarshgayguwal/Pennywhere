/**
 * The loan example, worked out the way backend/app/Services/Loans/LoanSchedule.php does it: interest of each month rounded
 * to the paisa, and the rest of the payment lowers the loan. Amounts are paise as bigint, never floats.
 */
export type Loan = { owed: bigint; /** In hundredths of a percent, so 8.5% is 850. */ rate: bigint; monthly: bigint }

export type PaidBack = { months: number; interest: bigint }

const MOST_MONTHS = 600

/** Null when it is never paid back. */
export function payBack({ owed, rate, monthly }: Loan): PaidBack | null {
  let left = owed
  let interest = 0n
  let months = 0

  while (left > 0n) {
    if (++months > MOST_MONTHS) return null
    // Half up: a year has 12 months, and the rate is in ten thousandths.
    const charged = (left * rate * 2n + 120_000n) / 240_000n
    const due = left + charged
    left = due - (monthly < due ? monthly : due)
    interest += charged
  }
  return { months, interest }
}

/** The smallest payment that also lowers the loan, in whole hundreds of rupees. */
export function leastMonthly(owed: bigint, rate: bigint): bigint {
  const step = 100_00n
  let monthly = ((owed * rate) / 120_000n / step + 1n) * step
  while (payBack({ owed, rate, monthly }) === null) monthly += step
  return monthly
}

export function durationText(months: number): string {
  const years = Math.floor(months / 12)
  const rest = months % 12
  const part = (count: number, word: string) => (count === 0 ? '' : `${count} ${word}${count === 1 ? '' : 's'}`)
  return [part(years, 'year'), part(rest, 'month')].filter(Boolean).join(' ') || '0 months'
}
