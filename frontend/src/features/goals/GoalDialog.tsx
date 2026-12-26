import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { DateField, SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount, formatRupees } from '../../lib/money'
import { useChangeGoal, type Goal, type GoalAccount } from './data'

type Props = { goal: Goal | null; accounts: GoalAccount[]; onClose: () => void }

export function GoalDialog({ goal, accounts, onClose }: Props) {
  const change = useChangeGoal()
  const [accountId, setAccountId] = useState(goal?.account_id)
  const [date, setDate] = useState(goal?.target_date ?? '')
  const [countsAll, setCountsAll] = useState(goal?.counts_all ?? true)
  const account = accounts.find((item) => item.id === accountId)
  const path = goal ? `/${goal.id}` : ''

  return (
    <Dialog title={goal ? `Edit ${goal.name}` : 'Add goal'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          const body = {
            name: String(form.get('name')),
            target_amount: cleanAmount(String(form.get('target_amount'))),
            target_date: date || null,
            ledger_account_id: accountId,
            counts_all: countsAll,
            saved: cleanAmount(String(form.get('saved') ?? '')) || null,
          }
          change.mutate({ method: goal ? 'PATCH' : 'POST', path, body }, { onSuccess: onClose })
        }}
      >
        <TextField label="What are you saving for?" name="name" required maxLength={60} autoComplete="off" defaultValue={goal?.name} error={fieldError(change.error, 'name')} />
        <TextField
          label="How much do you need? (₹)"
          name="target_amount"
          inputMode="decimal"
          autoComplete="off"
          required
          defaultValue={goal?.target_amount}
          error={fieldError(change.error, 'target_amount')}
        />
        <DateField label="By when? (optional)" value={date} onChange={setDate} error={fieldError(change.error, 'target_date')} />
        <SelectField
          label="Where is the money kept?"
          required
          value={accountId ?? ''}
          onChange={(event) => setAccountId(Number(event.target.value))}
          hint={account && `${formatRupees(account.amount)} is in it now.`}
          error={fieldError(change.error, 'ledger_account_id')}
        >
          <option value="" disabled>
            Choose an account
          </option>
          {accounts.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name.replace(' > ', ' › ')}
            </option>
          ))}
        </SelectField>
        <fieldset>
          <legend className="mb-2 text-sm font-medium">How much of it is for this goal?</legend>
          <Way checked={countsAll} onChoose={() => setCountsAll(true)} title="Everything in it" note="Follows the account by itself. What you set aside for other goals is left out." />
          <Way checked={!countsAll} onChoose={() => setCountsAll(false)} title="Only what I set aside" note="You say how much. Choose this when you also use the account for other things." />
        </fieldset>
        {!countsAll && (goal === null || goal.savings.length === 0) && (
          <TextField label="How much of it is for this already? (₹, optional)" name="saved" inputMode="decimal" autoComplete="off" error={fieldError(change.error, 'saved')} />
        )}
        <ErrorMessage error={change.error} />
        <div className="flex gap-2">
          {goal && (
            <Button look="danger" disabled={change.isPending} onClick={() => change.mutate({ method: 'DELETE', path }, { onSuccess: onClose })}>
              Remove goal
            </Button>
          )}
          <Button look="secondary" className="ml-auto" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save goal
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function Way({ checked, onChoose, title, note }: { checked: boolean; onChoose: () => void; title: string; note: string }) {
  return (
    <label className="flex items-start gap-3 py-1.5">
      <input type="radio" name="way" className="mt-1 size-4 shrink-0 accent-accent" checked={checked} onChange={onChoose} />
      <span>
        {title}
        <span className="block text-sm text-muted">{note}</span>
      </span>
    </label>
  )
}
