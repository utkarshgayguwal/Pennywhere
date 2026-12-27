import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { DateField, SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount } from '../../lib/money'
import { today } from '../../lib/period'
import { CategoryOptions } from '../imports/CategoryPicker'
import type { Choice } from '../imports/choices'
import type { BankAccount } from '../settings/data'
import { useSaveEntry, type Entry } from './data'

type Props = { entry: Entry | null; /** The category a new entry starts with. */ categoryId?: number; accounts: BankAccount[]; choices: Choice[]; onClose: () => void }

export function EntryDialog({ entry, categoryId, accounts, choices, onClose }: Props) {
  const save = useSaveEntry()
  // Money can be held in these, so a payment can be made from them.
  const holders = choices.filter((choice) => choice.group === 'moved').sort((a, b) => a.name.localeCompare(b.name))
  // Someone else can pay for the user, who then owes them.
  const people = choices.filter((choice) => choice.group === 'person').sort((a, b) => a.name.localeCompare(b.name))
  const [direction, setDirection] = useState<'in' | 'out'>(entry?.direction ?? 'out')
  const [date, setDate] = useState(entry?.date ?? today())
  const [accountId, setAccountId] = useState(entry?.account.id)
  const isOut = direction === 'out'
  const isPaidByPerson = people.some((person) => person.id === accountId)

  function changeDirection(next: 'in' | 'out') {
    setDirection(next)
    if (next === 'in' && isPaidByPerson) setAccountId(undefined)
  }

  return (
    <Dialog title={entry ? 'Edit entry' : 'Add entry'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          save.mutate(
            {
              id: entry?.id,
              body: {
                direction,
                amount: cleanAmount(String(form.get('amount'))),
                date,
                description: String(form.get('description')).trim(),
                account_id: accountId,
                category_id: Number(form.get('category_id')),
              },
            },
            { onSuccess: onClose },
          )
        }}
      >
        <div className="grid grid-cols-2 gap-4">
          <SelectField label="What happened?" value={direction} onChange={(event) => changeDirection(event.target.value === 'in' ? 'in' : 'out')}>
            <option value="out">I paid</option>
            <option value="in">I received</option>
          </SelectField>
          <TextField label="Amount (₹)" name="amount" inputMode="decimal" autoComplete="off" required defaultValue={entry?.amount} error={fieldError(save.error, 'amount')} />
        </div>
        <TextField
          label="What was it for?"
          name="description"
          required
          maxLength={200}
          autoComplete="off"
          defaultValue={entry?.narration}
          error={fieldError(save.error, 'description')}
        />
        <DateField label="Date" value={date} max={today()} onChange={setDate} error={fieldError(save.error, 'date')} />
        <SelectField
          label={isOut ? 'Paid from' : 'Received in'}
          required
          value={accountId ?? ''}
          onChange={(event) => setAccountId(Number(event.target.value))}
          hint={
            accounts.some((account) => account.ledger_account_id === accountId)
              ? 'When this payment is in a statement of that bank, the app asks whether it is the same one, so that it doesn’t count twice.'
              : isPaidByPerson
                ? 'They paid for you, so you owe them this amount.'
                : undefined
          }
          error={fieldError(save.error, 'account_id')}
        >
          <option value="" disabled>
            Choose where the money was
          </option>
          {holders.map((choice) => (
            <option key={choice.id} value={choice.id}>
              {choice.name}
            </option>
          ))}
          <optgroup label="Bank accounts">
            {accounts.map((account) => (
              <option key={account.id} value={account.ledger_account_id}>
                {account.nickname}
              </option>
            ))}
          </optgroup>
          {isOut && people.length > 0 && (
            <optgroup label="Someone who paid for me">
              {people.map((person) => (
                <option key={person.id} value={person.id}>
                  {person.name}
                </option>
              ))}
            </optgroup>
          )}
        </SelectField>
        <SelectField label="Category" name="category_id" required defaultValue={entry?.category.id ?? categoryId ?? ''} error={fieldError(save.error, 'category_id')}>
          <option value="" disabled>
            Choose a category
          </option>
          {/* An archived category is no choice any more, but an old entry can have it. */}
          {entry && !choices.some((choice) => choice.id === entry.category.id) && <option value={entry.category.id}>{entry.category.name}</option>}
          <CategoryOptions choices={choices} />
        </SelectField>
        <ErrorMessage error={save.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={save.isPending}>
            Save entry
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
