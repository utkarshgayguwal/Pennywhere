import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { TagLine } from '../tags/TagLine'
import { useDeleteEntry, useDifferent, useGroup, useMatch, type Different, type Entry, type EntryGroup } from './data'
import { GroupDialog } from './GroupDialog'

const quiet = 'text-muted underline underline-offset-4 hover:text-ink'

/** An entry added by hand, as a row of the transaction list. */
export function EntryRow({ entry, onEdit, onTag }: { entry: Entry; onEdit: () => void; onTag: () => void }) {
  const match = useMatch()
  const group = useGroup()
  const different = useDifferent()
  // Kept until the user leaves the page, so that a wrong click can be taken back.
  const [answered, setAnswered] = useState<Different | null>(null)
  const isBusy = match.isPending || group.isPending || different.isPending
  const [isDeleting, setIsDeleting] = useState(false)
  const [isGrouping, setIsGrouping] = useState(false)

  const answer = (pair: Different) => different.mutate(pair, { onSuccess: () => setAnswered(pair) })

  return (
    <tr className="border-b border-line align-top">
      <td />
      <td className="py-3 pr-4 tabular-nums max-md:text-muted">{formatDate(entry.date)}</td>
      <td data-place="wide" className="py-3 pr-4 break-words">
        <span className="block font-medium">{entry.narration}</span>
        <span className="block text-muted">{entry.account.nickname}, added by hand</span>
        {entry.is_bank_payment && entry.look_alikes.length === 0 && !entry.group && <span className="block text-muted">Not in that account’s statements yet</span>}
        <TagLine item={entry} onEdit={onTag} />
        <span className="mt-1 flex flex-wrap gap-x-4">
          <button type="button" className={quiet} onClick={onEdit}>
            Edit
          </button>
          <button type="button" className={quiet} onClick={() => setIsDeleting(true)}>
            Delete
          </button>
          <button type="button" className={quiet} onClick={() => setIsGrouping(true)}>
            Paid together with others
          </button>
        </span>
        {entry.look_alikes.length > 0 && (
          <div className="mt-2 rounded-md bg-selected p-3">
            <p className="font-medium">{entry.look_alikes.length === 1 ? 'Is this row of your statement the same payment?' : 'Is one of these rows of your statement the same payment?'}</p>
            {entry.look_alikes.map((row) => (
              <div key={row.id} className="mt-2">
                <span className="block break-words">
                  {formatDate(row.date)}, {row.narration}
                  {row.account !== entry.account.nickname && (
                    <span className="block text-muted">
                      This one is from {row.account}. If it is the same, your entry changes from {entry.account.nickname} to {row.account}.
                    </span>
                  )}
                </span>
                <Answers
                  disabled={isBusy}
                  onSame={() => match.mutate({ entryId: entry.id, rowId: row.id })}
                  onDifferent={() => answer({ rowId: row.id, entryIds: [entry.id] })}
                />
              </div>
            ))}
            <p className="mt-2 text-muted">Until you say that it is the same, both count.</p>
            <ErrorMessage error={match.error} />
          </div>
        )}
        {entry.group && (
          <div className="mt-2 rounded-md bg-selected p-3">
            <p className="font-medium">Are these entries together one row of your statement?</p>
            <ul className="mt-1">
              {entry.group.entries.map((part) => (
                <li key={part.id} className="flex justify-between gap-3">
                  <span className="min-w-0 break-words">{part.description}</span>
                  <span className="tabular-nums">{formatRupees(part.amount)}</span>
                </li>
              ))}
            </ul>
            <p className="mt-2 break-words">
              {formatRupees(entry.group.amount)} on {formatDate(entry.group.date)}, {entry.group.narration}
              <span className="block text-muted">{entry.group.account}</span>
            </p>
            <Answers disabled={isBusy} onSame={() => group.mutate(groupPair(entry.group!))} onDifferent={() => answer(groupPair(entry.group!))} />
            <p className="mt-2 text-muted">They add up to it exactly. Until you say that they are the same, all of them count.</p>
            <ErrorMessage error={group.error} />
          </div>
        )}
        {answered && (
          <p role="status" className="mt-2 text-muted">
            Saved as a different payment.{' '}
            <button type="button" className="underline underline-offset-4 hover:text-ink" disabled={isBusy} onClick={() => different.mutate({ ...answered, undo: true }, { onSuccess: () => setAnswered(null) })}>
              Undo
            </button>
          </p>
        )}
        <ErrorMessage error={different.error} />
        {isGrouping && <GroupDialog entry={entry} onClose={() => setIsGrouping(false)} />}
        {isDeleting && <DeleteDialog entry={entry} onClose={() => setIsDeleting(false)} />}
      </td>
      <td data-place="end" className="py-3 pr-4 text-right tabular-nums max-md:font-medium">
        {entry.direction === 'in' ? '+' : '−'}
        {formatRupees(entry.amount)}
      </td>
      <td data-label="Category" className="py-3">{entry.category.name}</td>
    </tr>
  )
}

const groupPair = (group: EntryGroup): Different => ({ rowId: group.id, entryIds: group.entries.map((part) => part.id) })

function Answers({ disabled, onSame, onDifferent }: { disabled: boolean; onSame: () => void; onDifferent: () => void }) {
  return (
    <div className="mt-2 flex flex-wrap gap-2">
      <Button look="secondary" disabled={disabled} onClick={onSame}>
        Same payment
      </Button>
      <Button look="secondary" disabled={disabled} onClick={onDifferent}>
        Different payment
      </Button>
    </div>
  )
}

function DeleteDialog({ entry, onClose }: { entry: Entry; onClose: () => void }) {
  const remove = useDeleteEntry()

  return (
    <Dialog title="Delete this entry?" onClose={onClose}>
      <p className="text-sm break-words">
        {entry.narration}, {formatRupees(entry.amount)} on {formatDate(entry.date)}. It can’t be undone.
      </p>
      <div className="mt-5 space-y-4">
        <ErrorMessage error={remove.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button look="danger" className="border border-danger px-4 py-2" disabled={remove.isPending} onClick={() => remove.mutate(entry.id, { onSuccess: onClose })}>
            Delete entry
          </Button>
        </div>
      </div>
    </Dialog>
  )
}
