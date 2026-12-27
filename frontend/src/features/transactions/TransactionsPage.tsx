import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Button } from '../../components/Button'
import { DownloadLink } from '../../components/DownloadLink'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { PageHeader } from '../../components/PageHeader'
import { Pager } from '../../components/Pager'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { CategoryOptions, CategoryPicker } from '../imports/CategoryPicker'
import { useCategoryChoices } from '../imports/choices'
import { RememberPrompt } from '../imports/RememberPrompt'
import { frequencyNames } from '../recurring/data'
import { SaveView } from '../reports/SaveView'
import { useBankAccounts } from '../settings/data'
import { useTags, type Tagging } from '../tags/data'
import { TagDialog } from '../tags/TagDialog'
import { TagLine } from '../tags/TagLine'
import { knownFilters, useGroup, useMatch, useRecategorize, useTransactions, useTransfer, type Entry, type FilterName, type Transaction } from './data'
import { EntryDialog } from './EntryDialog'
import { EntryRow } from './EntryRow'
import { Filters } from './Filters'
import { RepeatDialog } from './RepeatDialog'
import { SplitDialog } from './SplitDialog'
import { TransferDialog } from './TransferDialog'

export function TransactionsPage() {
  const [params, setParams] = useSearchParams()
  const transactions = useTransactions(params)
  const accounts = useBankAccounts()
  const choices = useCategoryChoices()
  const tags = useTags()
  const change = useRecategorize()
  const [selected, setSelected] = useState<number[]>([])
  const [askingFor, setAskingFor] = useState<number | null>(null)
  const undoTransfer = useTransfer()
  const undoMatch = useMatch()
  const undoGroup = useGroup()
  const [moving, setMoving] = useState<Transaction | null>(null)
  const [splitting, setSplitting] = useState<Transaction | null>(null)
  const [entering, setEntering] = useState<Entry | 'new' | null>(null)
  const [tagging, setTagging] = useState<Tagging | null>(null)
  const [repeating, setRepeating] = useState<Transaction | null>(null)

  function filter(changes: Partial<Record<FilterName, string>>) {
    setSelected([])
    // Read from the address bar itself: "params" is still the old one when two filters change in quick succession.
    const next = new URLSearchParams(window.location.search)
    if (!('page' in changes)) next.delete('page')
    for (const [name, value] of Object.entries(changes)) {
      if (value) next.set(name, value)
      else next.delete(name)
    }
    setParams(next, { replace: true })
  }

  const filters = knownFilters(params)
  filters.delete('page')

  const items = transactions.data?.items ?? []
  const selectable = items.filter((item) => !item.by_hand && canSelect(item))
  const allSelected = selectable.length > 0 && selected.length === selectable.length
  const sort = params.get('sort') ?? '-date'
  const first = items[0]
  const merchantName = params.get('merchant_id') && first && !first.by_hand ? first.merchant?.name : undefined

  const sortButton = (field: 'date' | 'amount', label: string) => (
    <button type="button" className="font-medium hover:text-ink" onClick={() => filter({ sort: sort === `-${field}` ? field : `-${field}` })}>
      {label}
      {sort === field && ' ↑'}
      {sort === `-${field}` && ' ↓'}
    </button>
  )
  const direction = (field: string) => (sort === field ? 'ascending' : sort === `-${field}` ? 'descending' : undefined)

  return (
    <>
      <PageHeader title="Transactions">
        <Button disabled={!choices.data || !accounts.data} onClick={() => setEntering('new')}>
          Add entry
        </Button>
      </PageHeader>
      <Filters
        params={params}
        onChange={filter}
        onClear={() => {
          setSelected([])
          setParams({}, { replace: true })
        }}
        accounts={accounts.data ?? []}
        choices={choices.data ?? []}
        tags={tags.data ?? []}
        merchantName={merchantName}
      />

      <div className="mt-6">
        <ErrorMessage error={transactions.error ?? choices.error ?? accounts.error ?? tags.error ?? change.error ?? undoTransfer.error ?? undoMatch.error ?? undoGroup.error} />
        {transactions.isPending && <p className="text-muted">Loading…</p>}
        {transactions.isSuccess && items.length === 0 && (
          <p>
            {params.size > 0 ? (
              'No transactions match these filters.'
            ) : (
              <>
                Your transactions appear here after you{' '}
                <Link to="/imports" className="font-medium text-accent underline underline-offset-4">
                  import a statement
                </Link>{' '}
                and add it to your ledger. Cash spending is in no statement, so use “Add entry” for that.
              </>
            )}
          </p>
        )}
        {transactions.data && choices.data && items.length > 0 && (
          <>
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
              <p className="text-sm tabular-nums" role="status">
                {transactions.data.meta.total} {transactions.data.meta.total === 1 ? 'transaction' : 'transactions'}. In{' '}
                {formatRupees(transactions.data.meta.money_in)}, out {formatRupees(transactions.data.meta.money_out)}.
              </p>
              <div className="flex flex-wrap gap-2">
                {filters.size > 0 && <SaveView screen="transactions" filters={Object.fromEntries(filters)} label="Save this list" note="It keeps the filters, and shows new transactions that match them." />}
                <DownloadLink href={`/api/transactions/export?${filters}`}>Download CSV</DownloadLink>
              </div>
            </div>

            {selected.length > 0 && (
              <form
                className="mt-4 flex flex-wrap items-end gap-3 rounded-md bg-selected p-4"
                onSubmit={(event) => {
                  event.preventDefault()
                  const categoryId = Number(new FormData(event.currentTarget).get('category_id'))
                  change.mutate({ ids: selected, categoryId }, { onSuccess: () => setSelected([]) })
                }}
              >
                <div className="w-full sm:w-72">
                  <SelectField label={`Category for ${selected.length} selected`} name="category_id" required defaultValue="">
                    <option value="" disabled>
                      Choose a category
                    </option>
                    <CategoryOptions choices={choices.data} />
                  </SelectField>
                </div>
                <Button type="submit" disabled={change.isPending}>
                  Change category
                </Button>
                <Button look="secondary" onClick={() => setTagging(selected)}>
                  Add tags
                </Button>
                <Button look="secondary" onClick={() => setSelected([])}>
                  Cancel
                </Button>
              </form>
            )}

            <table className="mt-4 list-table w-full table-fixed text-left text-sm">
              {/* On a phone this stays in sight as one line, to choose all rows and to sort. */}
              <thead data-keep className="text-muted max-md:block">
                <tr className="border-b border-line max-md:flex max-md:items-center max-md:gap-4">
                  <th className="w-9 py-2 max-md:w-auto">
                    <input
                      type="checkbox"
                      aria-label="Select all on this page"
                      className="size-4 accent-accent"
                      checked={allSelected}
                      onChange={() => setSelected(allSelected ? [] : selectable.map((item) => item.id))}
                    />
                  </th>
                  <th className="w-28 py-2 pr-4 font-medium max-md:w-auto max-md:pr-0" aria-sort={direction('date')}>
                    {sortButton('date', 'Date')}
                  </th>
                  <th className="py-2 pr-4 font-medium max-md:hidden">Description</th>
                  <th className="w-36 py-2 pr-4 text-right font-medium max-md:w-auto max-md:pr-0" aria-sort={direction('amount')}>
                    {sortButton('amount', 'Amount')}
                  </th>
                  <th className="w-44 py-2 font-medium max-md:hidden xl:w-60">Category</th>
                </tr>
              </thead>
              <tbody>
                {items.map((item) =>
                  item.by_hand ? (
                    <EntryRow key={`entry-${item.id}`} entry={item} onEdit={() => setEntering(item)} onTag={() => setTagging(item)} />
                  ) : (
                    <tr key={item.id} className="border-b border-line align-top max-md:grid-cols-[auto_minmax(0,1fr)_auto]!">
                      <td className="py-3 max-md:self-center">
                        {canSelect(item) && (
                          <input
                            type="checkbox"
                            aria-label={`Select ${item.narration}`}
                            className="size-4 accent-accent"
                            checked={selected.includes(item.id)}
                            onChange={(event) => setSelected((old) => (event.target.checked ? [...old, item.id] : old.filter((id) => id !== item.id)))}
                          />
                        )}
                      </td>
                      <td className="py-3 pr-4 tabular-nums max-md:text-muted">{formatDate(item.date)}</td>
                      <Description
                        item={item}
                        onRepeat={() => setRepeating(item)}
                        onTag={() => setTagging(item)}
                        onUnmatch={(entryId) => undoMatch.mutate({ entryId })}
                        onUngroup={() => undoGroup.mutate({ rowId: item.id })}
                      />
                      <td data-place="end" className="py-3 pr-4 text-right tabular-nums max-md:font-medium">
                        {item.direction === 'in' ? '+' : '−'}
                        {formatRupees(item.amount)}
                      </td>
                      <td data-place="wide" className="py-2">
                        {item.is_transfer ? (
                          <div className="py-1">
                            <span className="block text-muted">Transfer: {item.category.name}</span>
                            {!item.is_matched && <span className="block text-muted">Not in that account’s statements yet</span>}
                            <button
                              type="button"
                              className="text-muted underline underline-offset-4 hover:text-ink"
                              disabled={undoTransfer.isPending}
                              onClick={() => undoTransfer.mutate({ id: item.id })}
                            >
                              Not a transfer
                            </button>
                          </div>
                        ) : item.parts.length > 0 ? (
                          <Parts item={item} onChange={() => setSplitting(item)} />
                        ) : (
                          <CategoryPicker
                            label={`Category for ${item.narration}`}
                            value={item.category}
                            choices={choices.data}
                            disabled={change.isPending && change.variables.ids.includes(item.id)}
                            onChange={(categoryId) => change.mutate({ ids: [item.id], categoryId }, { onSuccess: () => setAskingFor(item.id) })}
                            onTransfer={() => setMoving(item)}
                            onSplit={() => setSplitting(item)}
                          />
                        )}
                        {askingFor === item.id && item.parts.length === 0 && item.merchant && item.merchant.remembered_category_id !== item.category.id && (
                          <RememberPrompt
                            category={item.category.name}
                            merchant={item.merchant.name}
                            disabled={change.isPending}
                            onAlways={() => change.mutate({ ids: [item.id], categoryId: item.category.id, remember: true })}
                            onOnce={() => setAskingFor(null)}
                          />
                        )}
                      </td>
                    </tr>
                  ),
                )}
              </tbody>
            </table>
            <Pager meta={transactions.data.meta} onChange={(page) => filter({ page: String(page) })} />
          </>
        )}
      </div>
      {moving && <TransferDialog item={moving} accounts={accounts.data ?? []} onClose={() => setMoving(null)} />}
      {splitting && choices.data && <SplitDialog item={splitting} choices={choices.data} onClose={() => setSplitting(null)} />}
      {entering && choices.data && accounts.data && (
        <EntryDialog entry={entering === 'new' ? null : entering} accounts={accounts.data} choices={choices.data} onClose={() => setEntering(null)} />
      )}
      {tagging && <TagDialog target={tagging} onClose={() => setTagging(null)} onSaved={() => setSelected([])} />}
      {repeating && <RepeatDialog item={repeating} onClose={() => setRepeating(null)} />}
    </>
  )
}

/** Only a payment with one category can get another one together with others. */
const canSelect = (item: Transaction) => !item.is_transfer && item.parts.length === 0

function Parts({ item, onChange }: { item: Transaction; onChange: () => void }) {
  return (
    <div className="py-1">
      <ul>
        {item.parts.map(({ category, amount }) => (
          <li key={category.id} className="flex justify-between gap-3">
            <span className="min-w-0 break-words">{category.name}</span>
            <span className="tabular-nums">{formatRupees(amount)}</span>
          </li>
        ))}
      </ul>
      <button type="button" aria-label={`Change split of ${item.narration}`} className="text-muted underline underline-offset-4 hover:text-ink" onClick={onChange}>
        Change split
      </button>
    </div>
  )
}

type DescriptionProps = { item: Transaction; onRepeat: () => void; onTag: () => void; onUnmatch: (entryId: number) => void; onUngroup: () => void }

function Description({ item, onRepeat, onTag, onUnmatch, onUngroup }: DescriptionProps) {
  return (
    <td data-place="wide" className="py-3 pr-4 break-words">
      {item.merchant && (
        <Link to={`/transactions?merchant_id=${item.merchant.id}`} className="font-medium hover:underline" title="See all payments">
          {item.merchant.name}
        </Link>
      )}
      <span className="block">{item.narration}</span>
      <span className="block text-muted">
        {item.account.nickname}, statement page {item.page}
      </span>
      {item.entry && (
        <span className="block">
          Your entry: {item.entry.description}{' '}
          <button type="button" className="ml-2 text-muted underline underline-offset-4 hover:text-ink" onClick={() => item.entry && onUnmatch(item.entry.id)}>
            Not the same payment
          </button>
        </span>
      )}
      {item.grouped_entries.length > 0 && (
        <span className="block">
          Your entries: {item.grouped_entries.map((entry) => `${entry.description} ${formatRupees(entry.amount)}`).join(', ')}{' '}
          <button type="button" className="ml-2 text-muted underline underline-offset-4 hover:text-ink" onClick={onUngroup}>
            Not the same payment
          </button>
        </span>
      )}
      {item.repeats ? (
        <Link to="/recurring" className="text-accent underline underline-offset-4">
          {frequencyNames[item.repeats]}
        </Link>
      ) : (
        item.can_repeat && (
          <button type="button" className="text-muted underline underline-offset-4 hover:text-ink" onClick={onRepeat}>
            Mark as recurring
          </button>
        )
      )}
      <TagLine item={item} onEdit={onTag} />
    </td>
  )
}
