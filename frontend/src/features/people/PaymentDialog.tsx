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
import { useSaveEntry } from '../transactions/data'
import type { Person } from './data'
import { paymentNote, type PaymentKind } from './words'

type Props = { person: Person; accounts: BankAccount[]; choices: Choice[]; onClose: () => void }

/** A payment with one person, who can't be changed here. */
export function PaymentDialog({ person, accounts, choices, onClose }: Props) {
  const save = useSaveEntry()
  const [kind, setKind] = useState<PaymentKind>('given')
  const [date, setDate] = useState(today())
  const [accountId, setAccountId] = useState<number>()
  const holders = choices.filter((choice) => choice.group === 'moved').sort((a, b) => a.name.localeCompare(b.name))

  return (
    <Dialog title={`Payment with ${person.name}`} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          // Whoever pays is the account, and what it was for is the category.
          const sides = kind === 'paid_for_me' ? { account_id: person.id, category_id: Number(form.get('category_id')) } : { account_id: accountId, category_id: person.id }
          save.mutate(
            {
              body: {
                direction: kind === 'received' ? 'in' : 'out',
                amount: cleanAmount(String(form.get('amount'))),
                date,
                description: String(form.get('description')).trim() || paymentNote(kind, person.name),
                ...sides,
              },
            },
            { onSuccess: onClose },
          )
        }}
      >
        <SelectField label="What happened?" value={kind} onChange={(event) => setKind(event.target.value as PaymentKind)}>
          <option value="given">I gave {person.name} money</option>
          <option value="received">{person.name} gave me money</option>
          <option value="paid_for_me">{person.name} paid for me</option>
        </SelectField>
        <TextField label="Amount (₹)" name="amount" inputMode="decimal" autoComplete="off" required error={fieldError(save.error, 'amount')} />
        <DateField label="Date" value={date} max={today()} onChange={setDate} error={fieldError(save.error, 'date')} />
        {kind === 'paid_for_me' ? (
          <SelectField key="category" label="What did they pay for?" name="category_id" required defaultValue="" error={fieldError(save.error, 'category_id')}>
            <option value="" disabled>
              Choose a category
            </option>
            <CategoryOptions choices={choices.filter((choice) => choice.group === 'expense' || choice.group === 'investment')} />
          </SelectField>
        ) : (
          <SelectField
            key="account"
            label={kind === 'given' ? 'Paid from' : 'Received in'}
            required
            value={accountId ?? ''}
            onChange={(event) => setAccountId(Number(event.target.value))}
            hint={
              accounts.some((account) => account.ledger_account_id === accountId)
                ? 'When this payment is in a statement of that bank, the app asks whether it is the same one, so that it doesn’t count twice.'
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
          </SelectField>
        )}
        <TextField label="Note (optional)" name="description" maxLength={200} autoComplete="off" error={fieldError(save.error, 'description')} />
        <ErrorMessage error={save.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={save.isPending}>
            Save payment
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
