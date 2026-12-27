import type { Choice } from './choices'

const groups: { group: Choice['group']; label: string }[] = [
  { group: 'expense', label: 'Spending' },
  { group: 'income', label: 'Income' },
  { group: 'investment', label: 'Investments' },
  { group: 'moved', label: 'Moved, not spent' },
  { group: 'person', label: 'Lent and borrowed' },
]

/** Every category inside a <select>, grouped by what it means for the books. */
export function CategoryOptions({ choices, only = () => true }: { choices: Choice[]; only?: (choice: Choice) => boolean }) {
  const parentName = (choice: Choice) => choices.find((item) => item.id === choice.parent_id)?.name
  const fullName = (choice: Choice) => [parentName(choice), choice.name].filter(Boolean).join(' › ')

  return (
    <>
      {groups.filter(({ group }) => choices.some((choice) => choice.group === group && only(choice))).map(({ group, label: groupLabel }) => (
        <optgroup key={group} label={groupLabel}>
          {choices
            .filter((choice) => choice.group === group && only(choice))
            .map((choice) => ({ id: choice.id, name: fullName(choice) }))
            .sort((a, b) => a.name.localeCompare(b.name))
            .map((choice) => (
              <option key={choice.id} value={choice.id}>
                {choice.name}
              </option>
            ))}
        </optgroup>
      ))}
    </>
  )
}

type Props = {
  label: string
  value: { id: number; name: string }
  choices: Choice[]
  disabled: boolean
  onChange: (categoryId: number) => void
  /** Offers a transfer to another own account, which needs a question of its own. */
  onTransfer?: () => void
  /** Offers to divide the payment between categories. */
  onSplit?: () => void
}

export function CategoryPicker({ label, value, choices, disabled, onChange, onTransfer, onSplit }: Props) {
  return (
    <select
      aria-label={label}
      value={value.id}
      disabled={disabled}
      onChange={({ target }) => {
        if (target.value === 'transfer') onTransfer?.()
        else if (target.value === 'split') onSplit?.()
        else onChange(Number(target.value))
      }}
      className="w-full rounded-md border border-control bg-surface px-2 py-1.5 text-sm text-ink disabled:opacity-60"
    >
      {/* The other account of a transfer is not a choice, but it can be the current value. */}
      {!choices.some((choice) => choice.id === value.id) && <option value={value.id}>{value.name}</option>}
      {onSplit && <option value="split">Split between categories…</option>}
      <CategoryOptions choices={choices} />
      {onTransfer && (
        <optgroup label="Between your accounts">
          <option value="transfer">Transfer with my other account…</option>
        </optgroup>
      )}
    </select>
  )
}
