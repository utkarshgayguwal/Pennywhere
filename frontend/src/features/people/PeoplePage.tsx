import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { useCategoryChoices } from '../imports/choices'
import { useBankAccounts } from '../settings/data'
import { usePeople, type Person } from './data'
import { PaymentDialog } from './PaymentDialog'
import { PersonDialog } from './PersonDialog'
import { balanceText } from './words'

export function PeoplePage() {
  const people = usePeople()
  const accounts = useBankAccounts()
  const choices = useCategoryChoices()
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const [payingId, setPayingId] = useState<number | null>(null)
  const all = people.data?.people ?? []
  const open = all.filter((person) => person.balance !== '0.00')
  const settled = all.filter((person) => person.balance === '0.00')
  const paying = all.find((person) => person.id === payingId)
  const edited = all.find((person) => person.id === editing)
  const row = (person: Person) => <Row key={person.id} person={person} canPay={!!choices.data && !!accounts.data} onPay={() => setPayingId(person.id)} onEdit={() => setEditing(person.id)} />

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Who owes what</h1>
          <p className="mt-1 max-w-prose text-muted">Money you lent and borrowed. It is not spending when you lend it, and not income when it comes back.</p>
        </div>
        <Button disabled={!people.data} onClick={() => setEditing('new')}>
          Add person
        </Button>
      </header>
      <div className="mt-6 max-w-3xl">
        <ErrorMessage error={people.error ?? accounts.error ?? choices.error} />
        {people.isPending && <p className="text-muted">Loading…</p>}
        {people.data && all.length === 0 && (
          <p className="max-w-prose">Add a person first. Then choose them as the category of a payment on the transactions screen, or add a cash payment here.</p>
        )}
        {people.data && all.length > 0 && (
          <dl className="grid grid-cols-2 gap-4">
            <Total name="Owed to you" amount={people.data.owed_to_you} />
            <Total name="You owe" amount={people.data.you_owe} />
          </dl>
        )}
        <ul className="mt-4">{open.map(row)}</ul>
        {settled.length > 0 && (
          <section className="mt-8">
            <h2 className="text-lg font-semibold">Settled</h2>
            <ul>{settled.map(row)}</ul>
          </section>
        )}
      </div>
      {(editing === 'new' || edited) && <PersonDialog person={edited ?? null} onClose={() => setEditing(null)} />}
      {paying && accounts.data && choices.data && (
        <PaymentDialog person={paying} accounts={accounts.data} choices={choices.data} onClose={() => setPayingId(null)} />
      )}
    </>
  )
}

function Total({ name, amount }: { name: string; amount: string }) {
  return (
    <div>
      <dt className="text-sm text-muted">{name}</dt>
      <dd className="text-2xl font-semibold tabular-nums">{formatRupees(amount)}</dd>
    </div>
  )
}

function Row({ person, canPay, onPay, onEdit }: { person: Person; canPay: boolean; onPay: () => void; onEdit: () => void }) {
  return (
    <li className="flex items-start justify-between gap-4 border-b border-line py-4">
      <div className="min-w-0">
        <h3 className="font-medium break-words">{person.name}</h3>
        <p className="tabular-nums">{balanceText(person.balance)}</p>
        {person.last_on ? (
          <Link to={`/transactions?category_id=${person.id}`} className="text-sm text-accent underline underline-offset-4">
            {person.payments === 1 ? '1 payment' : `${person.payments} payments`}, last on {formatDate(person.last_on)}
          </Link>
        ) : (
          <p className="text-sm text-muted">No payments yet</p>
        )}
      </div>
      <div className="flex shrink-0 gap-1">
        <Button look="quiet" aria-label={`Add payment with ${person.name}`} disabled={!canPay} onClick={onPay}>
          Add payment
        </Button>
        <Button look="quiet" aria-label={`Edit ${person.name}`} onClick={onEdit}>
          Edit
        </Button>
      </div>
    </li>
  )
}
