import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { TagLine } from '../tags/TagLine'
import { useDeleteEntry, useGroup, useMatch, type Entry } from './data'
import { GroupDialog } from './GroupDialog'

const quiet = 'text-muted underline underline-offset-4 hover:text-ink'

/** An entry added by hand, as a row of the transaction list. */
export function EntryRow({ entry, onEdit, onTag }: { entry: Entry; onEdit: () => void; onTag: () => void }) {
  const match = useMatch()
  const group = useGroup()
  const [isDeleting, setIsDeleting] = useState(false)
  const [isGrouping, setIsGrouping] = useState(false)

  return (
    <tr className="border-b border-line align-top">
      <td />
      <td className="py-3 pr-4 tabular-nums">{formatDate(entry.date)}</td>
      <td className="py-3 pr-4 break-words">
        <span className="block font-medium">{entry.narration}</span>
        <span className="block text-muted">{entry.account.nickname}, added by hand</span>
        {entry.is_bank_payment && entry.look_alikes.length === 0 && !entry.group && <span className="block text-muted">Not in that account’s statements yet</span>}
        <TagLine item={entry} onEdit={onTag} />
        <span className="mt-1 flex gap-4">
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
              <div key={row.id} className="mt-2 flex items-start justify-between gap-4">
                <span className="min-w-0 break-words">
                  {formatDate(row.date)}, {row.narration}
                  {row.account !== entry.account.nickname && (
                    <span className="block text-muted">
                      This one is from {row.account}. If it is the same, your entry changes from {entry.account.nickname} to {row.account}.
                    </span>
                  )}
                </span>
                <Button look="secondary" className="shrink-0" disabled={match.isPending} onClick={() => match.mutate({ entryId: entry.id, rowId: row.id })}>
                  Same payment
                </Button>
              </div>
            ))}
            <p className="mt-2 text-muted">Until you say so, both count. If it is a different payment, you don’t have to do anything.</p>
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
            <div className="mt-2 flex items-start justify-between gap-3">
              <span className="min-w-0 break-words">
                {formatRupees(entry.group.amount)} on {formatDate(entry.group.date)}, {entry.group.narration}
                <span className="block text-muted">{entry.group.account}</span>
              </span>
              <Button
                look="secondary"
                className="shrink-0"
                disabled={group.isPending}
                onClick={() => entry.group && group.mutate({ rowId: entry.group.id, entryIds: entry.group.entries.map((part) => part.id) })}
              >
                Same payment
              </Button>
            </div>
            <p className="mt-2 text-muted">They add up to it exactly. Until you say so, all of them count.</p>
            <ErrorMessage error={group.error} />
          </div>
        )}
        {isGrouping && <GroupDialog entry={entry} onClose={() => setIsGrouping(false)} />}
        {isDeleting && <DeleteDialog entry={entry} onClose={() => setIsDeleting(false)} />}
      </td>
      <td className="py-3 pr-4 text-right tabular-nums">
        {entry.direction === 'in' ? '+' : '−'}
        {formatRupees(entry.amount)}
      </td>
      <td className="py-3">{entry.category.name}</td>
    </tr>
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
