import { useEffect, useState } from 'react'
import { Button } from '../../components/Button'
import { DateField, SelectField, TextField } from '../../components/Field'
import { cleanAmount } from '../../lib/money'
import { CategoryOptions } from '../imports/CategoryPicker'
import type { Choice } from '../imports/choices'
import type { BankAccount } from '../settings/data'
import type { Tag } from '../tags/data'
import type { FilterName } from './data'

type Props = {
  params: URLSearchParams
  onChange: (changes: Partial<Record<FilterName, string>>) => void
  onClear: () => void
  accounts: BankAccount[]
  choices: Choice[]
  tags: Tag[]
  merchantName?: string
}

const foldedFilters: FilterName[] = ['from', 'to', 'category_id', 'transfers', 'account_id', 'direction', 'min_amount', 'max_amount', 'tag_id']

const kindNames: Record<string, string> = { expense: 'Spending', income: 'Income', investment: 'Investments' }

export function Filters({ params, onChange, onClear, accounts, choices, tags, merchantName }: Props) {
  const value = (name: FilterName) => params.get(name) ?? ''
  // Links from other screens can use these. They have no field of their own, so they show as a label that can be removed.
  const labels: { name: FilterName; text: string }[] = [
    ...(value('kind') ? [{ name: 'kind' as const, text: kindNames[value('kind')] ?? value('kind') }] : []),
    ...(value('needs_review') === '1' ? [{ name: 'needs_review' as const, text: 'Needs review' }] : []),
    ...(value('by_hand') === '1' ? [{ name: 'by_hand' as const, text: 'Added by hand' }] : []),
    ...(value('merchant_id') ? [{ name: 'merchant_id' as const, text: merchantName ?? 'One shop or person' }] : []),
  ]
  const isFiltered = [...params].some(([name, text]) => text && name !== 'page' && name !== 'sort')

  // A phone shows only the search at first.
  const [isOpen, setIsOpen] = useState(false)
  const inUse = foldedFilters.filter((name) => value(name)).length

  return (
    <section aria-label="Filters" className="mt-6">
      <div className="grid grid-cols-2 gap-x-3 gap-y-4 md:grid-cols-4 md:gap-4">
        <div className="col-span-2">
          <Typed label="Search" type="search" value={value('search')} onSettled={(search) => onChange({ search })} hint="A name, UPI ID or any text from the bank." />
        </div>
        <Button look="secondary" className="col-span-2 md:hidden" aria-expanded={isOpen} onClick={() => setIsOpen(!isOpen)}>
          {isOpen ? 'Fewer filters' : `More filters${inUse > 0 ? ` (${inUse} in use)` : ''}`}
        </Button>
        <div className={`contents ${isOpen ? '' : 'max-md:hidden'}`}>
          <DateField label="From" value={value('from')} max={value('to') || undefined} onChange={(from) => onChange({ from })} />
          <DateField label="To" value={value('to')} min={value('from') || undefined} onChange={(to) => onChange({ to })} />
          <SelectField
            label="Category"
            value={value('transfers') === '1' ? 'transfers' : value('category_id')}
            onChange={({ target: { value: chosen } }) => onChange(chosen === 'transfers' ? { transfers: '1', category_id: '' } : { transfers: '', category_id: chosen })}
          >
            <option value="">All</option>
            <CategoryOptions choices={choices} />
            <optgroup label="Between your accounts">
              <option value="transfers">Transfers</option>
            </optgroup>
          </SelectField>
          <SelectField label="Account" value={value('account_id')} onChange={(event) => onChange({ account_id: event.target.value })}>
            <option value="">All</option>
            {accounts.map((account) => (
              <option key={account.id} value={account.id}>
                {account.nickname}
              </option>
            ))}
          </SelectField>
          <SelectField label="Money" value={value('direction')} onChange={(event) => onChange({ direction: event.target.value })}>
            <option value="">In and out</option>
            <option value="out">Out</option>
            <option value="in">In</option>
          </SelectField>
          <div className="grid grid-cols-2 gap-2">
            <Typed label="Least ₹" inputMode="decimal" value={value('min_amount')} onSettled={(text) => onChange({ min_amount: amountOrNothing(text) })} />
            <Typed label="Most ₹" inputMode="decimal" value={value('max_amount')} onSettled={(text) => onChange({ max_amount: amountOrNothing(text) })} />
          </div>
          {tags.length > 0 && (
            <SelectField label="Tag" value={value('tag_id')} onChange={(event) => onChange({ tag_id: event.target.value })}>
              <option value="">All</option>
              {tags.map((tag) => (
                <option key={tag.id} value={tag.id}>
                  {tag.name}
                </option>
              ))}
            </SelectField>
          )}
        </div>
      </div>
      {isFiltered && (
        <div className="mt-4 flex flex-wrap items-center gap-2 text-sm">
          {labels.map((label) => (
            <Button key={label.name} look="secondary" aria-label={`Remove filter: ${label.text}`} onClick={() => onChange({ [label.name]: '' })}>
              {label.text} ×
            </Button>
          ))}
          <Button look="quiet" onClick={onClear}>
            Clear all filters
          </Button>
        </div>
      )}
    </section>
  )
}

function amountOrNothing(text: string): string {
  const amount = cleanAmount(text)
  return /^\d+(\.\d{1,2})?$/.test(amount) ? amount : ''
}

type TypedProps = { label: string; hint?: string; type?: string; inputMode?: 'decimal'; value: string; onSettled: (value: string) => void }

/** A text field that waits for a short pause, so the list is not loaded again for every letter. */
function Typed({ value, onSettled, ...props }: TypedProps) {
  const [text, setText] = useState(value)
  const [known, setKnown] = useState(value)

  // The value also changes from outside: "Clear all filters", or the browser's back button.
  if (value !== known) {
    setKnown(value)
    setText(value)
  }

  useEffect(() => {
    if (text === value) return
    const timer = setTimeout(() => onSettled(text), 350)
    return () => clearTimeout(timer)
  }, [text, value, onSettled])

  return <TextField {...props} value={text} onChange={(event) => setText(event.target.value)} />
}
