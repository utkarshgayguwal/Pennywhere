import { useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { CategoryOptions } from '../imports/CategoryPicker'
import { useCategoryChoices } from '../imports/choices'
import { useChange, useRulePreview, useRules, type Rule } from './data'

export function RulesPage() {
  const rules = useRules()
  const change = useChange('rules')
  const [search, setSearch] = useState('')
  const [editing, setEditing] = useState<Rule | 'new' | null>(null)

  const wanted = search.trim().toLowerCase()
  const visible = (rules.data ?? []).filter((rule) => `${rule.value} ${rule.category.name}`.toLowerCase().includes(wanted))
  const firstId = rules.data?.[0]?.id

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Keyword rules</h1>
          <p className="mt-1 max-w-prose text-muted">
            When the bank’s description has the keyword, the transaction gets the category. The first rule that matches wins. A category remembered for a shop
            or person comes before these rules.
          </p>
        </div>
        <Button onClick={() => setEditing('new')}>Add rule</Button>
      </header>

      <div className="mt-6 max-w-sm">
        <TextField label="Search rules" type="search" value={search} onChange={(event) => setSearch(event.target.value)} />
      </div>

      <div className="mt-6">
        {rules.isPending && <p className="text-muted">Loading…</p>}
        <ErrorMessage error={rules.error ?? change.error} />
        {rules.isSuccess && visible.length === 0 && <p>{wanted ? 'No rule matches your search.' : 'You have no rules yet.'}</p>}
        {visible.length > 0 && (
          <table className="w-full text-left text-sm">
            <thead className="text-muted">
              <tr className="border-b border-line">
                <th className="py-2 pr-4 font-medium">Keyword</th>
                <th className="py-2 pr-4 font-medium">Category</th>
                <th className="py-2 pr-4 font-medium">On</th>
                <th className="py-2">
                  <span className="sr-only">Actions</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {visible.map((rule) => (
                <tr key={rule.id} className={`border-b border-line ${rule.is_active ? '' : 'text-muted'}`}>
                  <td className="py-2 pr-4 break-all">
                    {rule.value}
                    {rule.operator === 'starts_word' && <span className="text-muted"> (start of a word)</span>}
                  </td>
                  <td className="py-2 pr-4">
                    {rule.category.name}
                    {rule.category.is_archived && ' (archived, so not used)'}
                  </td>
                  <td className="py-2 pr-4">
                    <input
                      type="checkbox"
                      aria-label={`Use the rule ${rule.value}`}
                      className="size-4 accent-accent"
                      checked={rule.is_active}
                      disabled={change.isPending}
                      onChange={(event) => change.mutate({ method: 'PATCH', path: `/${rule.id}`, body: { is_active: event.target.checked } })}
                    />
                  </td>
                  <td className="py-2 text-right">
                    {rule.id !== firstId && (
                      <Button
                        look="quiet"
                        aria-label={`Try ${rule.value} first`}
                        disabled={change.isPending}
                        onClick={() => change.mutate({ method: 'POST', path: `/${rule.id}/move-to-front` })}
                      >
                        Try first
                      </Button>
                    )}
                    <Button look="quiet" aria-label={`Edit ${rule.value}`} onClick={() => setEditing(rule)}>
                      Edit
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {editing && <RuleDialog rule={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />}
    </>
  )
}

function RuleDialog({ rule, onClose }: { rule: Rule | null; onClose: () => void }) {
  const change = useChange('rules')
  const preview = useRulePreview()
  const choices = useCategoryChoices()
  const [value, setValue] = useState(rule?.value ?? '')
  const [operator, setOperator] = useState<Rule['operator']>(rule?.operator ?? 'contains')

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const categoryId = Number(new FormData(event.currentTarget).get('category_id'))
    change.mutate(
      { method: rule ? 'PATCH' : 'POST', path: rule ? `/${rule.id}` : '', body: { value, operator, ...(categoryId ? { category_id: categoryId } : {}) } },
      { onSuccess: onClose },
    )
  }

  if (choices.isPending) return null

  return (
    <Dialog title={rule ? 'Edit rule' : 'Add rule'} onClose={onClose}>
      <form onSubmit={submit} className="space-y-5">
        <TextField
          label="Keyword"
          hint="Capitals and spaces don’t matter."
          required
          minLength={3}
          maxLength={100}
          value={value}
          onChange={(event) => {
            setValue(event.target.value)
            preview.reset()
          }}
          error={fieldError(change.error, 'value') ?? fieldError(preview.error, 'value')}
        />
        <SelectField
          label="Where it may appear"
          value={operator}
          onChange={(event) => {
            setOperator(event.target.value as Rule['operator'])
            preview.reset()
          }}
        >
          <option value="contains">Anywhere in the description</option>
          <option value="starts_word">Only at the start of a word</option>
        </SelectField>
        <div>
          <Button look="secondary" disabled={preview.isPending || value.trim().length < 3} onClick={() => preview.mutate({ value, operator })}>
            See what it matches
          </Button>
          {preview.data && (
            <div role="status" className="mt-3 text-sm">
              <p>
                {preview.data.count === 0
                  ? 'None of your imported transactions match.'
                  : `Matches ${preview.data.count} imported ${preview.data.count === 1 ? 'transaction' : 'transactions'}.`}
              </p>
              <ul className="mt-1 text-muted">
                {preview.data.examples.map((example, index) => (
                  <li key={index} className="truncate" title={example}>
                    {example}
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>
        <SelectField label="Category" name="category_id" required defaultValue={rule?.category.is_archived ? '' : (rule?.category.id ?? '')} error={fieldError(change.error, 'category_id')}>
          <option value="" disabled>
            Choose a category
          </option>
          <CategoryOptions choices={choices.data ?? []} />
        </SelectField>
        <p className="text-sm text-muted">This also updates a statement that waits for your review. Transactions already in your ledger stay as they are.</p>
        <ErrorMessage error={change.error ?? preview.error ?? choices.error} />
        <div className="flex gap-2">
          {rule && (
            <Button look="danger" disabled={change.isPending} onClick={() => change.mutate({ method: 'DELETE', path: `/${rule.id}` }, { onSuccess: onClose })}>
              Delete rule
            </Button>
          )}
          <Button look="secondary" className="ml-auto" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save rule
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
