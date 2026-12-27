import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { useChange } from '../settings/data'
import { useTags, type Tag } from './data'

export function TagsPage() {
  const tags = useTags()
  const [renaming, setRenaming] = useState<Tag | null>(null)
  const [deleting, setDeleting] = useState<Tag | null>(null)

  return (
    <>
      <h1 className="text-2xl font-semibold">Tags</h1>
      <p className="mt-1 max-w-prose text-muted">What something cost altogether, such as a trip, whatever the categories. Refunds are taken off, and moving your own money doesn’t count.</p>
      <div className="mt-6">
        <ErrorMessage error={tags.error} />
        {tags.isPending && <p className="text-muted">Loading…</p>}
        {tags.data?.length === 0 && (
          <p>
            You have no tags yet. Open your{' '}
            <Link to="/transactions" className="font-medium text-accent underline underline-offset-4">
              transactions
            </Link>
            , tick the payments that belong together and choose “Add tags”.
          </p>
        )}
        <ul className="max-w-3xl">
          {tags.data?.map((tag) => (
            <Row key={tag.id} tag={tag} onRename={() => setRenaming(tag)} onDelete={() => setDeleting(tag)} />
          ))}
        </ul>
      </div>
      {renaming && <RenameDialog tag={renaming} onClose={() => setRenaming(null)} />}
      {deleting && <DeleteDialog tag={deleting} onClose={() => setDeleting(null)} />}
    </>
  )
}

const payments = (count: number) => `${count} ${count === 1 ? 'payment' : 'payments'}`

function Row({ tag, onRename, onDelete }: { tag: Tag; onRename: () => void; onDelete: () => void }) {
  return (
    <li className="border-b border-line py-5">
      <div className="flex items-baseline justify-between gap-4">
        <Link to={`/transactions?tag_id=${tag.id}`} className="min-w-0 text-lg font-medium break-words hover:underline" title="See the transactions">
          {tag.name}
        </Link>
        <span className="text-lg font-medium whitespace-nowrap tabular-nums">{formatRupees(tag.spent)}</span>
      </div>
      <div className="mt-1 flex flex-wrap items-center justify-between gap-x-4 text-sm text-muted">
        <span>
          {tag.from && tag.to
            ? `${payments(tag.count)}, ${tag.from === tag.to ? formatDate(tag.from) : `${formatDate(tag.from)} to ${formatDate(tag.to)}`}`
            : 'No payments have this tag now.'}
        </span>
        <span className="flex shrink-0 gap-1 max-sm:-ml-2">
          <Button look="quiet" aria-label={`Rename ${tag.name}`} onClick={onRename}>
            Rename
          </Button>
          <Button look="danger" aria-label={`Delete ${tag.name}`} onClick={onDelete}>
            Delete
          </Button>
        </span>
      </div>
      {tag.categories.length > 0 && (
        <dl className="mt-2 max-w-sm text-sm">
          {tag.categories.map((category) => (
            <div key={category.name} className="flex justify-between gap-4 py-0.5">
              <dt className="min-w-0 break-words">{category.name}</dt>
              <dd className="tabular-nums">{formatRupees(category.amount)}</dd>
            </div>
          ))}
        </dl>
      )}
    </li>
  )
}

function RenameDialog({ tag, onClose }: { tag: Tag; onClose: () => void }) {
  const change = useChange('tags')

  return (
    <Dialog title="Rename tag" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          change.mutate({ method: 'PATCH', path: `/${tag.id}`, body: { name: new FormData(event.currentTarget).get('name') } }, { onSuccess: onClose })
        }}
      >
        <TextField label="Name" name="name" required maxLength={50} autoComplete="off" defaultValue={tag.name} error={fieldError(change.error, 'name')} />
        {!fieldError(change.error, 'name') && <ErrorMessage error={change.error} />}
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save name
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function DeleteDialog({ tag, onClose }: { tag: Tag; onClose: () => void }) {
  const change = useChange('tags')

  return (
    <Dialog title="Delete this tag?" onClose={onClose}>
      <p className="text-sm break-words">
        “{tag.name}” is taken off {payments(tag.count)}. The payments themselves stay as they are. It can’t be undone.
      </p>
      <div className="mt-5 space-y-4">
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button
            look="danger"
            className="border border-danger px-4 py-2"
            disabled={change.isPending}
            onClick={() => change.mutate({ method: 'DELETE', path: `/${tag.id}` }, { onSuccess: onClose })}
          >
            Delete tag
          </Button>
        </div>
      </div>
    </Dialog>
  )
}
