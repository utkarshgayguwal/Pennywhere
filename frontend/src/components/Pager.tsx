import type { PageMeta } from '../lib/api'
import { Button } from './Button'

export function Pager({ meta, onChange }: { meta: PageMeta; onChange: (page: number) => void }) {
  if (meta.last_page === 1) return null
  return (
    <nav aria-label="Pages" className="mt-4 flex items-center gap-3 text-sm max-sm:justify-between">
      <Button look="secondary" disabled={meta.current_page === 1} onClick={() => onChange(meta.current_page - 1)}>
        Previous
      </Button>
      <span>
        Page {meta.current_page} of {meta.last_page}
      </span>
      <Button look="secondary" disabled={meta.current_page === meta.last_page} onClick={() => onChange(meta.current_page + 1)}>
        Next
      </Button>
    </nav>
  )
}
