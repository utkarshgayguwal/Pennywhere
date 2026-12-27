import { formatRupees } from '../../lib/money'

export function balanceText(balance: string): string {
  if (balance === '0.00') return 'Settled'
  return balance.startsWith('-') ? `You owe ${formatRupees(balance.slice(1))}` : `Owes you ${formatRupees(balance)}`
}

/** What happened between the user and a person. */
export type PaymentKind = 'given' | 'received' | 'paid_for_me'

/** What an entry is called when the user writes no note. */
export function paymentNote(kind: PaymentKind, name: string): string {
  switch (kind) {
    case 'given':
      return `Given to ${name}`
    case 'received':
      return `Received from ${name}`
    case 'paid_for_me':
      return `Paid by ${name}`
  }
}
