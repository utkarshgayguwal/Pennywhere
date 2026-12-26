import { useState } from 'react'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import { useLoans, type Loan, type Loans } from './data'
import { ExtraPlanner } from './ExtraPlanner'
import { LoanDialog } from './LoanDialog'
import { dayText, rateText } from './words'

export function LoansPage() {
  const loans = useLoans()
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const edited = loans.data?.loans.find((loan) => loan.id === editing)

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Loans</h1>
          <p className="mt-1 max-w-prose text-muted">When each loan ends, what it still costs you, and what you save by paying extra.</p>
        </div>
        <Button onClick={() => setEditing('new')}>Add loan</Button>
      </header>
      <div className="mt-6 max-w-3xl">
        <ErrorMessage error={loans.error} />
        {loans.isPending && <p className="text-muted">Loading…</p>}
        {loans.data?.loans.length === 0 && <p>You have no loans here. To add one, have your loan statement ready: you need what you still owe, the interest rate and the EMI.</p>}
        {loans.data && <Total loans={loans.data} />}
        <ul>
          {loans.data?.loans.map((loan) => (
            // A changed loan starts with an empty planner, because the old result no longer fits.
            <Row key={`${loan.id} ${loan.owed} ${loan.yearly_rate} ${loan.emi} ${loan.emi_day}`} loan={loan} onEdit={() => setEditing(loan.id)} />
          ))}
        </ul>
      </div>
      {(editing === 'new' || edited) && <LoanDialog loan={edited ?? null} onClose={() => setEditing(null)} />}
    </>
  )
}

function Total({ loans: { total, monthly, loans } }: { loans: Loans }) {
  if (loans.filter((loan) => loan.owed !== '0.00').length < 2) return null

  return (
    <p className="mb-2">
      You owe <span className="font-semibold tabular-nums">{formatRupees(total)}</span> altogether, and pay {formatRupees(monthly)} each month.
    </p>
  )
}

function Row({ loan, onEdit }: { loan: Loan; onEdit: () => void }) {
  const [isOpen, setIsOpen] = useState(false)
  const { plan } = loan

  return (
    <li className="border-b border-line py-5">
      <div className="flex items-start justify-between gap-4">
        <div className="min-w-0">
          <h2 className="font-medium break-words">{loan.name}</h2>
          <p className="text-sm text-muted">
            EMI of {formatRupees(loan.emi)} on the {dayText(loan.emi_day)}, at {rateText(loan.yearly_rate)} a year
          </p>
        </div>
        <Button look="quiet" aria-label={`Edit ${loan.name}`} onClick={onEdit}>
          Edit
        </Button>
      </div>
      {plan.end === null || loan.next_due === null ? (
        <p className="mt-3">Paid back. You can remove it, or enter what you still owe if the bank says otherwise.</p>
      ) : (
        <>
          <dl className="mt-3 grid grid-cols-3 gap-4">
            <Fact name="Still owed today" value={formatRupees(loan.owed)} />
            <Fact name="Ends" value={monthName(plan.end)} note={plan.months === 1 ? '1 EMI left' : `${plan.months} EMIs left`} />
            <Fact name="Interest still to pay" value={formatRupees(plan.interest)} />
          </dl>
          <p className="mt-3 text-sm">
            {formatRupees(loan.next_interest)} of your next EMI, on {formatDate(loan.next_due)}, is interest. Only the rest lowers what you owe.
          </p>
          <Button look="secondary" className="mt-3" aria-expanded={isOpen} aria-label={`What if I pay extra on ${loan.name}?`} onClick={() => setIsOpen(!isOpen)}>
            {isOpen ? 'Hide' : 'What if I pay extra?'}
          </Button>
          {isOpen && <ExtraPlanner loan={loan} />}
        </>
      )}
    </li>
  )
}

function Fact({ name, value, note }: { name: string; value: string; note?: string }) {
  return (
    <div>
      <dt className="text-sm text-muted">{name}</dt>
      <dd className="text-lg font-semibold tabular-nums">{value}</dd>
      {note && <dd className="text-sm text-muted">{note}</dd>}
    </div>
  )
}
