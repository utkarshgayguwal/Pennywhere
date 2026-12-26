import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { DateField, SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { cleanAmount, formatRupees } from '../../lib/money'
import { today } from '../../lib/period'
import { useChangeGoal, type Goal, type GoalAccount } from './data'

export function SetAsideDialog({ goal, account, onClose }: { goal: Goal; account: GoalAccount | undefined; onClose: () => void }) {
  const save = useChangeGoal()
  const remove = useChangeGoal()
  const [date, setDate] = useState(today())
  const [takesOut, setTakesOut] = useState(false)

  return (
    <Dialog title={`Set aside for ${goal.name}`} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const amount = cleanAmount(String(new FormData(event.currentTarget).get('amount'))).replace(/^-/, '')
          save.mutate({ method: 'POST', path: `/${goal.id}/savings`, body: { amount: takesOut ? `-${amount}` : amount, date } }, { onSuccess: onClose })
        }}
      >
        <p className="text-sm text-muted">This is only a note in the app. No money moves at your bank.</p>
        <SelectField label="What do you want to do?" value={takesOut ? 'out' : 'in'} onChange={(event) => setTakesOut(event.target.value === 'out')}>
          <option value="in">Set money aside for it</option>
          <option value="out">Take money out of it</option>
        </SelectField>
        <TextField
          label="Amount (₹)"
          name="amount"
          inputMode="decimal"
          autoComplete="off"
          required
          hint={takesOut ? `${formatRupees(goal.saved)} is set aside.` : account && !account.free.startsWith('-') ? `${formatRupees(account.free)} in the account is not set aside yet.` : undefined}
          error={fieldError(save.error, 'amount')}
        />
        <DateField label="On which day?" value={date} max={today()} onChange={setDate} error={fieldError(save.error, 'date')} />
        {goal.savings.length > 0 && (
          <section>
            <h3 className="text-sm font-medium">So far</h3>
            <ul className="mt-1 max-h-48 overflow-y-auto text-sm">
              {goal.savings.map((saving) => (
                <li key={saving.id} className="flex items-center gap-4 border-b border-line py-1 tabular-nums">
                  <span className="flex-1">{formatDate(saving.date)}</span>
                  <span>{saving.amount.startsWith('-') ? `${formatRupees(saving.amount.slice(1))} taken out` : formatRupees(saving.amount)}</span>
                  <Button
                    look="quiet"
                    aria-label={`Remove the amount of ${formatDate(saving.date)}`}
                    disabled={remove.isPending}
                    onClick={() => remove.mutate({ method: 'DELETE', path: `/savings/${saving.id}` })}
                  >
                    Remove
                  </Button>
                </li>
              ))}
            </ul>
          </section>
        )}
        <ErrorMessage error={save.error ?? remove.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={save.isPending || date === ''}>
            {takesOut ? 'Take out' : 'Set aside'}
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
