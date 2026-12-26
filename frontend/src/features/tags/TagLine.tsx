import { Link } from 'react-router'
import type { Entry, Transaction } from '../transactions/data'

/** The tags of a payment, and the way to change them. */
export function TagLine({ item, onEdit }: { item: Transaction | Entry; onEdit: () => void }) {
  return (
    <span className="mt-1 flex flex-wrap items-center gap-2">
      {item.tags.map((tag) => (
        <Link key={tag.id} to={`/transactions?tag_id=${tag.id}`} className="max-w-full rounded-md bg-selected px-2 py-0.5 break-words hover:underline" title="See everything with this tag">
          {tag.name}
        </Link>
      ))}
      <button
        type="button"
        aria-label={`${item.tags.length > 0 ? 'Change tags' : 'Add tag'} of ${item.narration}`}
        className="text-muted underline underline-offset-4 hover:text-ink"
        onClick={onEdit}
      >
        {item.tags.length > 0 ? 'Change tags' : 'Add tag'}
      </button>
    </span>
  )
}
