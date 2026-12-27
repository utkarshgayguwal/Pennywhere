import { formatRupees } from '../../lib/money'

export function balanceText(balance: string): string {
  if (balance === '0.00') return 'Settled'
  return balance.startsWith('-') ? `You owe ${formatRupees(balance.slice(1))}` : `Owes you ${formatRupees(balance)}`
}
