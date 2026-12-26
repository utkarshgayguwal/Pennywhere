import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { DateField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount } from '../../lib/money'
import { today } from '../../lib/period'
import { useChangeLoan, type Loan } from './data'

export function LoanDialog({ loan, onClose }: { loan: Loan | null; onClose: () => void }) {
  const change = useChangeLoan()
  const [date, setDate] = useState(loan?.owed_on ?? today())
  const path = loan ? `/${loan.id}` : ''

  return (
    <Dialog title={loan ? `Edit ${loan.name}` : 'Add loan'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          const amount = (name: string) => cleanAmount(String(form.get(name)))
          const body = {
            name: String(form.get('name')),
            owed_amount: amount('owed_amount'),
            owed_on: date,
            yearly_rate: amount('yearly_rate').replace('%', ''),
            emi: amount('emi'),
            emi_day: amount('emi_day'),
          }
          change.mutate({ method: loan ? 'PATCH' : 'POST', path, body }, { onSuccess: onClose })
        }}
      >
        <TextField label="Which loan is it?" name="name" required maxLength={60} autoComplete="off" defaultValue={loan?.name} error={fieldError(change.error, 'name')} />
        <TextField
          label="What do you still owe? (₹)"
          name="owed_amount"
          inputMode="decimal"
          autoComplete="off"
          required
          defaultValue={loan?.owed_amount}
          hint="Banks call it “outstanding principal”. It is in your loan statement or app."
          error={fieldError(change.error, 'owed_amount')}
        />
        <DateField
          label="On which day?"
          value={date}
          max={today()}
          onChange={setDate}
          hint="Each EMI after this day is taken off by itself."
          error={fieldError(change.error, 'owed_on')}
        />
        <TextField
          label="Interest for a year (%)"
          name="yearly_rate"
          inputMode="decimal"
          autoComplete="off"
          required
          defaultValue={loan?.yearly_rate.replace(/\.?0+$/, '')}
          error={fieldError(change.error, 'yearly_rate')}
        />
        <div className="grid grid-cols-2 items-start gap-4">
          <TextField label="EMI each month (₹)" name="emi" inputMode="decimal" autoComplete="off" required defaultValue={loan?.emi} error={fieldError(change.error, 'emi')} />
          <TextField
            label="Day of the month"
            name="emi_day"
            type="number"
            min={1}
            max={31}
            autoComplete="off"
            required
            defaultValue={loan?.emi_day}
            error={fieldError(change.error, 'emi_day')}
          />
        </div>
        <ErrorMessage error={change.error} />
        <div className="flex gap-2">
          {loan && (
            <Button look="danger" disabled={change.isPending} onClick={() => change.mutate({ method: 'DELETE', path }, { onSuccess: onClose })}>
              Remove loan
            </Button>
          )}
          <Button look="secondary" className="ml-auto" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending || date === ''}>
            Save loan
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
