import { useDeferredValue, useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { fieldError } from '../../lib/api'
import { CategoryOptions } from '../imports/CategoryPicker'
import { useCategoryChoices } from '../imports/choices'
import { useChange, useMerchants, type Merchant } from './data'

type Open = { merchant: Merchant; dialog: 'edit' | 'merge' }

export function MerchantsPage() {
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [open, setOpen] = useState<Open | null>(null)
  const merchants = useMerchants(useDeferredValue(search.trim()), page)
  const items = merchants.data?.items ?? []

  return (
    <>
      <h1 className="text-2xl font-semibold">Shops and people</h1>
      <p className="mt-1 max-w-prose text-muted">
        Everyone you paid or received money from. Banks often print only a code, so give them a name you know. The category you set here is used for their next
        payments.
      </p>

      <div className="mt-6 max-w-sm">
        <TextField
          label="Search by name or UPI ID"
          type="search"
          value={search}
          onChange={(event) => {
            setSearch(event.target.value)
            setPage(1)
          }}
        />
      </div>

      <div className="mt-6">
        {merchants.isPending && <p className="text-muted">Loading…</p>}
        <ErrorMessage error={merchants.error} />
        {merchants.isSuccess && items.length === 0 && <p>{search ? 'Nobody matches your search.' : 'They appear here after you import a statement.'}</p>}
        {merchants.data && items.length > 0 && (
          <>
            <table className="list-table w-full table-fixed text-left text-sm">
              <thead className="text-muted">
                <tr className="border-b border-line">
                  <th className="py-2 pr-4 font-medium">Name</th>
                  <th className="w-24 py-2 pr-4 font-medium">Kind</th>
                  <th className="w-44 py-2 pr-4 font-medium">Category</th>
                  <th className="w-24 py-2 pr-4 text-right font-medium">Payments</th>
                  <th className="w-36 py-2">
                    <span className="sr-only">Actions</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {items.map((merchant) => (
                  <tr key={merchant.id} className="border-b border-line align-top">
                    <td data-place="wide" className="py-3 pr-4 break-words">
                      <span className="max-md:font-medium">{merchant.name}</span>
                      {merchant.bank_names.some((name) => name !== merchant.name) && (
                        <span className="block text-muted">{merchant.bank_names.join(', ')}</span>
                      )}
                    </td>
                    <td data-label="Kind" className="py-3 pr-4">{merchant.kind === 'shop' ? 'Shop' : 'Person'}</td>
                    <td data-label="Category" className={`py-3 pr-4 ${merchant.category ? '' : 'text-muted'}`}>{merchant.category?.name ?? 'Not set'}</td>
                    <td data-label="Payments" className="py-3 pr-4 text-right tabular-nums">{merchant.transactions_count}</td>
                    <td data-place="wide" className="py-2 text-right max-md:-ml-2">
                      <Button look="quiet" aria-label={`Edit ${merchant.name}`} onClick={() => setOpen({ merchant, dialog: 'edit' })}>
                        Edit
                      </Button>
                      <Button look="quiet" aria-label={`Merge ${merchant.name}`} onClick={() => setOpen({ merchant, dialog: 'merge' })}>
                        Merge
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            <Pager meta={merchants.data.meta} onChange={setPage} />
          </>
        )}
      </div>

      {open?.dialog === 'edit' && <EditDialog merchant={open.merchant} onClose={() => setOpen(null)} />}
      {open?.dialog === 'merge' && <MergeDialog merchant={open.merchant} onClose={() => setOpen(null)} />}
    </>
  )
}

type DialogProps = { merchant: Merchant; onClose: () => void }

function EditDialog({ merchant, onClose }: DialogProps) {
  const change = useChange('merchants')
  const choices = useCategoryChoices()

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    const categoryId = form.get('category_id')
    change.mutate(
      {
        method: 'PATCH',
        path: `/${merchant.id}`,
        body: {
          name: form.get('name'),
          kind: form.get('kind'),
          // Only sent when changed, so an archived category does not get in the way of a new name.
          ...(categoryId === String(merchant.category?.id ?? '') ? {} : { category_id: categoryId ? Number(categoryId) : null }),
        },
      },
      { onSuccess: onClose },
    )
  }

  if (choices.isPending) return null
  const isMissing = merchant.category && !choices.data?.some((choice) => choice.id === merchant.category?.id)

  return (
    <Dialog title="Edit shop or person" onClose={onClose}>
      <form onSubmit={submit} className="space-y-5">
        <TextField label="Name" name="name" required maxLength={100} defaultValue={merchant.name} error={fieldError(change.error, 'name')} />
        <SelectField
          label="Kind"
          name="kind"
          defaultValue={merchant.kind}
          hint="For a shop, the category you choose in a statement is remembered by itself. For a person, the app asks first."
        >
          <option value="shop">Shop</option>
          <option value="person">Person</option>
        </SelectField>
        <SelectField label="Category for their payments" name="category_id" defaultValue={merchant.category?.id ?? ''} error={fieldError(change.error, 'category_id')}>
          <option value="">Not set</option>
          {isMissing && merchant.category && <option value={merchant.category.id}>{merchant.category.name} (archived)</option>}
          <CategoryOptions choices={choices.data ?? []} />
        </SelectField>
        <p className="text-sm text-muted">This also updates a statement that waits for your review. Transactions already in your ledger stay as they are.</p>
        <ErrorMessage error={change.error ?? choices.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function MergeDialog({ merchant, onClose }: DialogProps) {
  const change = useChange('merchants')
  const [search, setSearch] = useState('')
  const [intoId, setIntoId] = useState<number | null>(null)
  const found = useMerchants(useDeferredValue(search.trim()), 1)
  const others = (found.data?.items ?? []).filter((item) => item.id !== merchant.id).slice(0, 8)
  const into = others.find((item) => item.id === intoId)

  return (
    <Dialog title={`Merge ${merchant.name}`} onClose={onClose}>
      <div className="space-y-5">
        <p className="text-sm">Use this when one shop or person appears twice, for example with two UPI IDs.</p>
        <TextField label="Find the one to keep" type="search" value={search} onChange={(event) => setSearch(event.target.value)} />
        <fieldset>
          <legend className="sr-only">The one to keep</legend>
          {others.map((item) => (
            <label key={item.id} className="flex items-center gap-3 border-b border-line py-2 text-sm">
              <input type="radio" name="into" className="size-4 accent-accent" checked={item.id === intoId} onChange={() => setIntoId(item.id)} />
              <span className="min-w-0 break-words">{item.name}</span>
            </label>
          ))}
          {found.isSuccess && others.length === 0 && <p className="text-sm">Nobody else matches.</p>}
        </fieldset>
        {into && (
          <p className="text-sm">
            All payments of {merchant.name} move to {into.name}. This can’t be undone.
          </p>
        )}
        <ErrorMessage error={change.error ?? found.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button
            disabled={!into || change.isPending}
            onClick={() => change.mutate({ method: 'POST', path: `/${merchant.id}/merge`, body: { into_id: intoId } }, { onSuccess: onClose })}
          >
            Merge
          </Button>
        </div>
      </div>
    </Dialog>
  )
}
