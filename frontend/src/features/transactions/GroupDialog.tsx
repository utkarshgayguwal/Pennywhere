import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { useGroup, useGroups, type Entry, type EntryGroup } from './data'
import { compareSum } from './split'

/** Finds the one bank payment that this entry and others were. */
export function GroupDialog({ entry, onClose }: { entry: Entry; onClose: () => void }) {
  const groups = useGroups(entry.id)

  return (
    <Dialog title="Paid together with others" onClose={onClose}>
      <p className="text-sm">For when you wrote down several things, and the bank shows them as one payment.</p>
      <div className="mt-5">
        <ErrorMessage error={groups.error} />
        {groups.isPending && <p className="text-sm text-muted">Loading…</p>}
        {groups.data && groups.data.length > 0 && <Choose entry={entry} rows={groups.data} onClose={onClose} />}
        {groups.data?.length === 0 && (
          <>
            <p className="text-sm">
              No row of your statements fits yet. It has to be within 7 days of this entry, or 1 day if it is another account, and your entries near it have to be enough to
              add up to it. Import the statement or add the other entries first.
            </p>
            <div className="mt-5 flex justify-end">
              <Button look="secondary" onClick={onClose}>
                Close
              </Button>
            </div>
          </>
        )}
      </div>
    </Dialog>
  )
}

function Choose({ entry, rows, onClose }: { entry: Entry; rows: EntryGroup[]; onClose: () => void }) {
  const group = useGroup()
  const [rowId, setRowId] = useState(rows[0].id)
  const [chosen, setChosen] = useState([entry.id])
  const row = rows.find((candidate) => candidate.id === rowId) ?? rows[0]
  const parts = row.entries.filter((part) => chosen.includes(part.id))
  const { is, by } = compareSum(
    row.amount,
    parts.map((part) => part.amount),
  )

  return (
    <form
      className="space-y-5"
      onSubmit={(event) => {
        event.preventDefault()
        group.mutate({ rowId: row.id, entryIds: parts.map((part) => part.id) }, { onSuccess: onClose })
      }}
    >
      <SelectField label="Row of your statement" value={row.id} onChange={(event) => setRowId(Number(event.target.value))}>
        {rows.map((candidate) => (
          <option key={candidate.id} value={candidate.id}>
            {formatRupees(candidate.amount)} on {formatDate(candidate.date)}, {candidate.narration}
          </option>
        ))}
      </SelectField>
      <fieldset className="text-sm">
        <legend className="font-medium">Your entries that were part of it</legend>
        <ul className="mt-2 max-h-64 overflow-y-auto">
          {row.entries.map((part) => (
            <li key={part.id}>
              <label className="flex items-start gap-3 py-1.5">
                <input
                  type="checkbox"
                  className="mt-0.5 size-4 shrink-0 accent-accent"
                  checked={chosen.includes(part.id)}
                  disabled={part.id === entry.id}
                  onChange={(event) => setChosen((old) => (event.target.checked ? [...old, part.id] : old.filter((id) => id !== part.id)))}
                />
                <span className="min-w-0 flex-1 break-words">
                  {part.description}
                  <span className="block text-muted">{formatDate(part.date)}</span>
                </span>
                <span className="tabular-nums">{formatRupees(part.amount)}</span>
              </label>
            </li>
          ))}
        </ul>
      </fieldset>
      <p className="text-sm" role="status">
        {is === 'equal' ? `They add up to ${formatRupees(row.amount)}.` : `${formatRupees(by)} ${is === 'less' ? 'still missing' : 'too much'} for ${formatRupees(row.amount)}.`}
      </p>
      <ErrorMessage error={group.error} />
      <div className="flex justify-end gap-2">
        <Button look="secondary" onClick={onClose}>
          Cancel
        </Button>
        <Button type="submit" disabled={is !== 'equal' || group.isPending}>
          Save as one payment
        </Button>
      </div>
    </form>
  )
}
