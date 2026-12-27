import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount } from '../../lib/money'
import { monthName, today } from '../../lib/period'
import { useChangePlanned, type Planned } from './data'
import { monthChoices } from './words'

export function PlannedDialog({ planned, onClose }: { planned: Planned | null; onClose: () => void }) {
  const change = useChangePlanned()
  const [isMonthly, setIsMonthly] = useState(planned?.is_monthly ?? false)
  const path = planned ? `/${planned.id}` : ''

  return (
    <Dialog title={planned ? `Edit ${planned.name}` : 'Add something planned'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          const body = {
            name: String(form.get('name')),
            direction: String(form.get('direction')),
            amount: cleanAmount(String(form.get('amount'))),
            month: String(form.get('month')),
            is_monthly: isMonthly,
          }
          change.mutate({ method: planned ? 'PATCH' : 'POST', path, body }, { onSuccess: onClose })
        }}
      >
        <TextField label="What is it?" name="name" required maxLength={60} autoComplete="off" defaultValue={planned?.name} error={fieldError(change.error, 'name')} />
        <SelectField label="Which way does the money go?" name="direction" defaultValue={planned?.direction ?? 'out'}>
          <option value="out">I pay it</option>
          <option value="in">I get it</option>
        </SelectField>
        <TextField label="Amount (₹)" name="amount" inputMode="decimal" autoComplete="off" required defaultValue={planned?.amount} error={fieldError(change.error, 'amount')} />
        <SelectField
          label="How often?"
          value={isMonthly ? 'monthly' : 'once'}
          onChange={(event) => setIsMonthly(event.target.value === 'monthly')}
          hint={isMonthly ? 'Enter only the change, such as ₹5,000 for a raise from ₹40,000 to ₹45,000.' : undefined}
        >
          <option value="once">Once</option>
          <option value="monthly">Every month from then on</option>
        </SelectField>
        <SelectField label={isMonthly ? 'From which month?' : 'In which month?'} name="month" defaultValue={planned?.month ?? today().slice(0, 7)} error={fieldError(change.error, 'month')}>
          {monthChoices(today().slice(0, 7), 24, planned?.month).map((month) => (
            <option key={month} value={month}>
              {monthName(month)}
            </option>
          ))}
        </SelectField>
        <ErrorMessage error={change.error} />
        <div className="flex gap-2">
          {planned && (
            <Button look="danger" disabled={change.isPending} onClick={() => change.mutate({ method: 'DELETE', path }, { onSuccess: onClose })}>
              Remove
            </Button>
          )}
          <Button look="secondary" className="ml-auto" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
