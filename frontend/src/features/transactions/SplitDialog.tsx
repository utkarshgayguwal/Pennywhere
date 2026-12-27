import { useRef, useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { cleanAmount, formatRupees } from '../../lib/money'
import { CategoryOptions } from '../imports/CategoryPicker'
import type { Choice } from '../imports/choices'
import { useSplit, type Transaction } from './data'
import { restOf } from './split'

type Part = { key: number; categoryId?: number; amount: string }

/** The last part always gets what the others leave, so the parts can't add up to anything but the payment. */
export function SplitDialog({ item, choices, onClose }: { item: Transaction; choices: Choice[]; onClose: () => void }) {
  const save = useSplit()
  const nextKey = useRef(item.parts.length + 2)
  const [parts, setParts] = useState<Part[]>(
    item.parts.length > 0
      ? item.parts.map(({ category, amount }, key) => ({ key, categoryId: category.id, amount }))
      : [
          { key: 0, categoryId: choices.find((choice) => choice.id === item.category.id && !choice.is_system)?.id, amount: '' },
          { key: 1, amount: '' },
        ],
  )
  const typed = parts.slice(0, -1).map((part) => part.amount)
  const rest = restOf(item.amount, typed)
  const isTooMuch = rest === null && typed.every((amount) => restOf('99999999999999', [amount]) !== null)
  const change = (key: number, changes: Partial<Part>) => setParts((old) => old.map((part) => (part.key === key ? { ...part, ...changes } : part)))

  return (
    <Dialog title="Split this payment" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          if (rest === null) return
          const amounts = [...typed.map(cleanAmount), rest]
          save.mutate({ id: item.id, parts: parts.map(({ categoryId }, index) => ({ category_id: categoryId ?? 0, amount: amounts[index] })) }, { onSuccess: onClose })
        }}
      >
        <p className="text-sm break-words">
          {formatRupees(item.amount)} on {formatDate(item.date)}, {item.merchant?.name ?? item.narration}
        </p>
        <ul className="space-y-4">
          {parts.map((part, index) => {
            const isLast = index === parts.length - 1
            const used = parts.filter((other) => other !== part).map((other) => other.categoryId)
            return (
              <li key={part.key} className="grid grid-cols-[minmax(0,1fr)_7rem_2.25rem] items-start gap-2 sm:gap-3">
                <SelectField
                  label={`Category ${index + 1}`}
                  required
                  value={part.categoryId ?? ''}
                  onChange={(event) => change(part.key, { categoryId: Number(event.target.value) })}
                  error={fieldError(save.error, `parts.${index}.category_id`)}
                >
                  <option value="" disabled>
                    Choose
                  </option>
                  <CategoryOptions choices={choices} only={(choice) => !used.includes(choice.id)} />
                </SelectField>
                {isLast ? (
                  <div>
                    <span className="mb-1 block text-sm font-medium">The rest</span>
                    <output className="block py-2 text-base tabular-nums">{rest === null ? '–' : formatRupees(rest)}</output>
                  </div>
                ) : (
                  <TextField
                    label="Amount (₹)"
                    inputMode="decimal"
                    autoComplete="off"
                    required
                    value={part.amount}
                    onChange={(event) => change(part.key, { amount: event.target.value })}
                    error={fieldError(save.error, `parts.${index}.amount`)}
                  />
                )}
                {parts.length > 1 && (
                  <Button look="quiet" className="mt-7 px-0!" aria-label={`Remove category ${index + 1}`} onClick={() => setParts((old) => old.filter((other) => other !== part))}>
                    ×
                  </Button>
                )}
              </li>
            )
          })}
        </ul>
        {isTooMuch && (
          <p role="alert" className="text-sm text-danger">
            These parts use up the whole {formatRupees(item.amount)}. Leave something for the last one, or remove it.
          </p>
        )}
        {parts.length < 20 && (
          <Button look="secondary" onClick={() => setParts((old) => [...old.slice(0, -1), { key: nextKey.current++, amount: '' }, ...old.slice(-1)])}>
            Add a category
          </Button>
        )}
        <ErrorMessage error={save.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={save.isPending || rest === null}>
            {parts.length > 1 ? 'Save split' : 'Save as one category'}
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
