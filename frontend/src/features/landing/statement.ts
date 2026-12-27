/** The check behind "nothing is missing", small enough to play with. Amounts are whole rupees as bigint, never floats. */
export type Payment = { id: string; name: string; amount: bigint }

export type CheckedRow = Payment & {
  /** What the bank printed beside the payment. */
  printed: bigint
  /** The balance before it, with this payment. */
  expected: bigint
  /** How much is missing just before this row. Below zero means that money went out. */
  missing: bigint
}

/** The bank's balances never change. Only what the reader gets to see does. */
export function checkRows(start: bigint, payments: Payment[], takenOut: string | null): CheckedRow[] {
  let truth = start
  let before = start
  const rows: CheckedRow[] = []

  for (const payment of payments) {
    truth += payment.amount
    if (payment.id === takenOut) continue
    const expected = before + payment.amount
    rows.push({ ...payment, printed: truth, expected, missing: truth - expected })
    before = truth
  }
  return rows
}
