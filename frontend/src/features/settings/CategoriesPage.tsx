import { useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { PageHeader } from '../../components/PageHeader'
import { fieldError } from '../../lib/api'
import { useCategories, useChange, type Category, type CategoryKind } from './data'

const kinds: { kind: CategoryKind; label: string; note: string }[] = [
  { kind: 'expense', label: 'Spending', note: 'Where your money goes.' },
  { kind: 'income', label: 'Income', note: 'Where your money comes from.' },
  { kind: 'investment', label: 'Investments', note: 'Money you still own, so it never counts as spending.' },
]

export function CategoriesPage() {
  const categories = useCategories()
  const change = useChange('categories')
  const [kind, setKind] = useState<CategoryKind>('expense')
  const [showArchived, setShowArchived] = useState(false)
  const [editing, setEditing] = useState<Category | 'new' | null>(null)
  const [merging, setMerging] = useState<Category | null>(null)

  const all = (categories.data ?? []).filter((category) => category.kind === kind)
  const visible = all.filter((category) => showArchived || !category.is_archived)
  const hasChildren = (category: Category) => all.some((item) => item.parent_id === category.id)
  const childrenOf = (parent: Category) => visible.filter((category) => category.parent_id === parent.id)

  const row = (category: Category) => (
    <div className="flex items-center gap-1 border-b border-line py-2 sm:gap-3">
      <span className="size-3 shrink-0 rounded-full" style={{ background: category.colour ?? 'var(--control)' }} />
      <span className={`min-w-0 flex-1 break-words max-sm:pl-2 ${category.is_archived ? 'text-muted' : ''}`}>
        {category.name}
        {category.is_archived && ' (archived)'}
      </span>
      <Button look="quiet" className="max-sm:px-2" aria-label={`Edit ${category.name}`} onClick={() => setEditing(category)}>
        Edit
      </Button>
      {!category.is_system && !hasChildren(category) && (
        <Button look="quiet" className="max-sm:px-2" aria-label={`Merge ${category.name}`} onClick={() => setMerging(category)}>
          Merge
        </Button>
      )}
      {!category.is_system && (
        <Button
          look="quiet"
          className="max-sm:px-2"
          aria-label={`${category.is_archived ? 'Restore' : 'Archive'} ${category.name}`}
          disabled={change.isPending}
          onClick={() => change.mutate({ method: 'POST', path: `/${category.id}/${category.is_archived ? 'restore' : 'archive'}` })}
        >
          {category.is_archived ? 'Restore' : 'Archive'}
        </Button>
      )}
    </div>
  )

  return (
    <>
      <PageHeader title="Categories" note={kinds.find((item) => item.kind === kind)?.note}>
        <Button onClick={() => setEditing('new')}>Add category</Button>
      </PageHeader>

      <div className="mt-6 flex flex-wrap items-center gap-2">
        {kinds.map((item) => (
          <Button
            key={item.kind}
            look="secondary"
            aria-pressed={kind === item.kind}
            className={kind === item.kind ? 'bg-selected' : ''}
            onClick={() => setKind(item.kind)}
          >
            {item.label}
          </Button>
        ))}
        <label className="flex items-center gap-2 text-sm pointer-coarse:min-h-11 sm:ml-auto">
          <input type="checkbox" className="size-4 accent-accent" checked={showArchived} onChange={(event) => setShowArchived(event.target.checked)} />
          Show archived
        </label>
      </div>

      <div className="mt-6">
        {categories.isPending && <p className="text-muted">Loading…</p>}
        <ErrorMessage error={categories.error ?? change.error} />
        <ul>
          {visible
            .filter((category) => category.parent_id === null)
            .map((category) => (
              <li key={category.id}>
                {row(category)}
                {childrenOf(category).length > 0 && (
                  <ul className="pl-4 sm:pl-6">
                    {childrenOf(category).map((child) => (
                      <li key={child.id}>{row(child)}</li>
                    ))}
                  </ul>
                )}
              </li>
            ))}
        </ul>
      </div>

      {editing && <CategoryDialog category={editing === 'new' ? null : editing} kind={kind} siblings={all} onClose={() => setEditing(null)} />}
      {merging && <MergeDialog category={merging} siblings={all} onClose={() => setMerging(null)} />}
    </>
  )
}

function MergeDialog({ category, siblings, onClose }: { category: Category; siblings: Category[]; onClose: () => void }) {
  const change = useChange('categories')
  const others = siblings.filter((item) => item.id !== category.id && !item.is_archived)

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const intoId = Number(new FormData(event.currentTarget).get('into_id'))
    change.mutate({ method: 'POST', path: `/${category.id}/merge`, body: { into_id: intoId } }, { onSuccess: onClose })
  }

  return (
    <Dialog title={`Merge ${category.name}`} onClose={onClose}>
      <form onSubmit={submit} className="space-y-5">
        <SelectField label="Move everything into" name="into_id" required defaultValue="" error={fieldError(change.error, 'into_id')}>
          <option value="" disabled>
            Choose a category
          </option>
          {others.map((item) => (
            <option key={item.id} value={item.id}>
              {[others.find((parent) => parent.id === item.parent_id)?.name, item.name].filter(Boolean).join(' › ')}
            </option>
          ))}
        </SelectField>
        <p className="text-sm">
          Its transactions, rules, shops and people move too, and {category.name} is removed. This can’t be undone. To only hide it, use Archive.
        </p>
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Merge
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

type DialogProps = { category: Category | null; kind: CategoryKind; siblings: Category[]; onClose: () => void }

function CategoryDialog({ category, kind, siblings, onClose }: DialogProps) {
  const change = useChange('categories')
  const hasChildren = siblings.some((item) => item.parent_id === category?.id)
  const canNest = !category?.is_system && !hasChildren
  const parents = siblings.filter((item) => item.parent_id === null && !item.is_system && !item.is_archived && item.id !== category?.id)

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    const parentId = form.get('parent_id')

    change.mutate(
      {
        method: category ? 'PATCH' : 'POST',
        path: category ? `/${category.id}` : '',
        body: {
          name: form.get('name'),
          colour: form.get('colour'),
          ...(canNest ? { parent_id: parentId ? Number(parentId) : null } : {}),
          ...(category ? {} : { kind }),
        },
      },
      { onSuccess: onClose },
    )
  }

  return (
    <Dialog title={category ? 'Edit category' : 'Add category'} onClose={onClose}>
      <form onSubmit={submit} className="space-y-5">
        <TextField label="Name" name="name" required maxLength={100} defaultValue={category?.name} error={fieldError(change.error, 'name')} />
        {canNest && (
          <SelectField label="Inside" name="parent_id" defaultValue={category?.parent_id ?? ''} error={fieldError(change.error, 'parent_id')}>
            <option value="">Nothing, keep it at the top level</option>
            {parents.map((parent) => (
              <option key={parent.id} value={parent.id}>
                {parent.name}
              </option>
            ))}
          </SelectField>
        )}
        <label className="flex items-center gap-3 text-sm font-medium">
          <input type="color" name="colour" defaultValue={category?.colour ?? '#4b5563'} className="h-9 w-14 rounded-md" />
          Colour in charts
        </label>
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save category
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
