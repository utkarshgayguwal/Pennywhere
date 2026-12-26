import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount, formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import { CategoryOptions } from '../imports/CategoryPicker'
import type { Choice } from '../imports/choices'
import { useSaveBudget, type Budget, type BudgetPeriod, type Budgets } from './data'

type Props = { budget: Budget | null; month: string; budgets: Budgets; choices: Choice[]; onClose: () => void }

export function BudgetDialog({ budget, month, budgets, choices, onClose }: Props) {
  const save = useSaveBudget()
  const [categoryId, setCategoryId] = useState(budget?.category.id)
  const [period, setPeriod] = useState<BudgetPeriod>(budget?.period ?? 'month')
  const usual = categoryId === undefined ? undefined : budgets.usual[categoryId]
  const taken = new Set(budgets.items.map((item) => item.category.id))

  return (
    <Dialog title={budget ? `Budget for ${budget.category.name.replace(' > ', ' › ')}` : 'Add budget'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          if (categoryId === undefined) return
          const amount = cleanAmount(String(new FormData(event.currentTarget).get('amount')))
          save.mutate({ categoryId, month, limit: { amount, period } }, { onSuccess: onClose })
        }}
      >
        {!budget && (
          <SelectField
            label="Category"
            required
            value={categoryId ?? ''}
            onChange={(event) => setCategoryId(Number(event.target.value))}
            hint="A category includes its sub-categories."
            error={fieldError(save.error, 'category_id')}
          >
            <option value="" disabled>
              Choose a category
            </option>
            <CategoryOptions choices={choices} only={(choice) => choice.group === 'expense' && !choice.is_system && !taken.has(choice.id)} />
          </SelectField>
        )}
        <SelectField label="How often" value={period} onChange={(event) => setPeriod(event.target.value === 'year' ? 'year' : 'month')}>
          <option value="month">Each month</option>
          <option value="year">Each year, from January</option>
        </SelectField>
        <TextField
          label="Limit (₹)"
          name="amount"
          inputMode="decimal"
          autoComplete="off"
          required
          defaultValue={budget?.limit}
          hint={usual && `You usually spend about ${formatRupees(usual)} a month on this.`}
          error={fieldError(save.error, 'amount')}
        />
        <p className="text-sm text-muted">This counts from {monthName(month)} on. Earlier months stay as they were.</p>
        <ErrorMessage error={save.error} />
        <div className="flex gap-2">
          {budget && (
            <Button look="danger" disabled={save.isPending} onClick={() => save.mutate({ categoryId: budget.category.id, month, limit: null }, { onSuccess: onClose })}>
              Remove budget
            </Button>
          )}
          <Button look="secondary" className="ml-auto" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={save.isPending}>
            Save budget
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
