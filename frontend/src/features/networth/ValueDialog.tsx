import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { DateField, SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { cleanAmount, formatRupees } from '../../lib/money'
import { today } from '../../lib/period'
import { useRemoveValue, useSaveValue, type Holding } from './data'

type Props = { accounts: Holding[]; accountId: number | null; onClose: () => void }

/** Without an account, the user chooses one first. */
export function ValueDialog({ accounts, accountId, onClose }: Props) {
  const save = useSaveValue()
  const remove = useRemoveValue()
  const [chosenId, setChosenId] = useState(accountId)
  const [date, setDate] = useState(today())
  const holding = accounts.find((account) => account.id === chosenId)
  const options = (type: Holding['type']) =>
    accounts
      .filter((account) => account.type === type && !account.is_bank && !account.is_person)
      .map((account) => (
        <option key={account.id} value={account.id}>
          {account.name.replace(' > ', ' › ')}
        </option>
      ))

  return (
    <Dialog title={accountId === null || !holding ? 'Add something you own or owe' : holding.name.replace(' > ', ' › ')} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          if (chosenId === null) return
          const amount = cleanAmount(String(new FormData(event.currentTarget).get('amount')))
          save.mutate({ accountId: chosenId, amount, date }, { onSuccess: onClose })
        }}
      >
        {accountId === null && (
          <div>
            <SelectField label="What is it?" required value={chosenId ?? ''} onChange={(event) => setChosenId(Number(event.target.value))}>
              <option value="" disabled>
                Choose
              </option>
              <optgroup label="You own">{options('asset')}</optgroup>
              <optgroup label="You owe">{options('liability')}</optgroup>
            </SelectField>
            <p className="mt-1 text-sm text-muted">
              Not in the list, such as gold or a house? First{' '}
              <Link to="/settings/categories" className="text-accent underline underline-offset-4">
                add a category
              </Link>{' '}
              under Investments.
            </p>
          </div>
        )}
        <TextField
          label={holding?.type === 'liability' ? 'What do you still owe? (₹)' : 'What is it worth? (₹)'}
          name="amount"
          inputMode="decimal"
          autoComplete="off"
          required
          error={fieldError(save.error, 'amount')}
        />
        <DateField
          label="On which day?"
          value={date}
          max={today()}
          onChange={setDate}
          hint="Payments after this day are counted on top by themselves."
          error={fieldError(save.error, 'date')}
        />
        {holding && holding.values.length > 0 && (
          <section>
            <h3 className="text-sm font-medium">Values you entered</h3>
            <ul className="mt-1 max-h-48 overflow-y-auto text-sm">
              {holding.values.map((value) => (
                <li key={value.id} className="flex items-center gap-4 border-b border-line py-1 tabular-nums">
                  <span className="flex-1">{formatDate(value.valued_on)}</span>
                  <span>{formatRupees(value.amount)}</span>
                  <Button look="quiet" aria-label={`Remove the value of ${formatDate(value.valued_on)}`} disabled={remove.isPending} onClick={() => remove.mutate(value.id)}>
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
            Save value
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
