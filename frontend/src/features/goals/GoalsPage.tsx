import { useState } from 'react'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { useGoals, type Goal, type GoalAccount } from './data'
import { GoalDialog } from './GoalDialog'
import { paceText, statusNames } from './pace'
import { SetAsideDialog } from './SetAsideDialog'

export function GoalsPage() {
  const goals = useGoals()
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const [savingId, setSavingId] = useState<number | null>(null)
  const find = (id: number | 'new' | null) => goals.data?.goals.find((goal) => goal.id === id)
  const accountOf = (goal: Goal) => goals.data?.accounts.find((account) => account.id === goal.account_id)
  const edited = find(editing)
  const saving = find(savingId)

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Goals</h1>
          <p className="mt-1 max-w-prose text-muted">What you are saving for, and whether you get there in time. A goal is only a plan: it never moves money.</p>
        </div>
        <Button disabled={!goals.data} onClick={() => setEditing('new')}>
          Add goal
        </Button>
      </header>
      <div className="mt-6 max-w-3xl">
        <ErrorMessage error={goals.error} />
        {goals.isPending && <p className="text-muted">Loading…</p>}
        {goals.data?.goals.length === 0 && <p>You have no goals yet. Add one for something you want, such as a laptop or a trip.</p>}
        {goals.data && <TooMuch accounts={goals.data.accounts} />}
        <ul>
          {goals.data?.goals.map((goal) => (
            <Row key={goal.id} goal={goal} account={accountOf(goal)} onEdit={() => setEditing(goal.id)} onSetAside={() => setSavingId(goal.id)} />
          ))}
        </ul>
      </div>
      {goals.data && (editing === 'new' || edited) && <GoalDialog goal={edited ?? null} accounts={goals.data.accounts} onClose={() => setEditing(null)} />}
      {saving && <SetAsideDialog goal={saving} account={accountOf(saving)} onClose={() => setSavingId(null)} />}
    </>
  )
}

function TooMuch({ accounts }: { accounts: GoalAccount[] }) {
  // An account can be below zero by itself. That is no fault of a goal.
  const over = accounts.filter((account) => account.free.startsWith('-') && account.free !== account.amount)

  return over.map((account) => (
    <p key={account.id} role="status" className="mb-4 rounded-md border border-danger bg-surface p-3 text-sm">
      Your goals have set aside {formatRupees(account.free.slice(1))} more than there is in {account.name.replace(' > ', ' › ')}. Take some out of a goal.
    </p>
  ))
}

type RowProps = { goal: Goal; account: GoalAccount | undefined; onEdit: () => void; onSetAside: () => void }

function Row({ goal, account, onEdit, onSetAside }: RowProps) {
  const status = statusNames[goal.status]
  const isBad = goal.status === 'behind' || goal.status === 'late'

  return (
    <li className="border-b border-line py-5">
      <div className="flex items-start justify-between gap-4">
        <div className="min-w-0">
          <h2 className="font-medium break-words">
            {goal.name}
            {status && <span className={`ml-3 text-sm ${isBad ? 'text-danger' : 'text-accent'}`}>{status}</span>}
          </h2>
          <p className="text-sm break-words text-muted">
            {goal.target_date && `By ${formatDate(goal.target_date)}, `}
            {goal.target_date ? 'kept in' : 'Kept in'} {account?.name.replace(' > ', ' › ')}
          </p>
        </div>
        <div className="flex shrink-0 gap-1">
          {!goal.counts_all && (
            <Button look="quiet" aria-label={`Set aside for ${goal.name}`} onClick={onSetAside}>
              Set aside
            </Button>
          )}
          <Button look="quiet" aria-label={`Edit ${goal.name}`} onClick={onEdit}>
            Edit
          </Button>
        </div>
      </div>
      <div className="mt-3 h-2 overflow-hidden rounded-full bg-line" aria-hidden>
        <div className="h-full rounded-full bg-accent" style={{ width: `${goal.saved_percent}%` }} />
      </div>
      <p className="mt-1 flex justify-between gap-4 text-sm tabular-nums">
        <span className="text-muted">
          {formatRupees(goal.saved)} of {formatRupees(goal.target_amount)} ({goal.saved_percent}%)
        </span>
        {goal.left !== '0.00' && <span>{formatRupees(goal.left)} left</span>}
      </p>
      <p className="mt-2 text-sm">{paceText(goal)}</p>
    </li>
  )
}
