import { cleanAmount } from '../../lib/money'

function inPaise(amount: string): bigint | null {
  const [, rupees, paise = ''] = /^(\d+)(?:\.(\d{1,2}))?$/.exec(amount) ?? []
  return rupees === undefined ? null : BigInt(rupees + paise.padEnd(2, '0'))
}

/**
 * What the typed parts leave of an amount, such as "300.00". Null while a part is no amount above zero, or when nothing is left.
 * Counted in whole paise, so nothing is lost to rounding.
 */
export function restOf(total: string, typed: string[]): string | null {
  let rest = inPaise(total) ?? 0n
  for (const text of typed) {
    const part = inPaise(cleanAmount(text))
    if (!part) return null
    rest -= part
  }
  return rest > 0n ? `${rest / 100n}.${String(rest % 100n).padStart(2, '0')}` : null
}
