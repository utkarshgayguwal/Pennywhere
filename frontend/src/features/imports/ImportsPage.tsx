import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router'
import { Button } from '../../components/Button'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { useBankAccounts, type BankAccount } from '../settings/data'
import { useImports, useUpload, type ImportStatus } from './data'

const statusText: Record<ImportStatus, string> = {
  processing: 'Being read',
  ready: 'Waiting for your review',
  failed: 'Could not be read',
  confirmed: 'In your ledger',
}

export function ImportsPage() {
  const accounts = useBankAccounts()

  return (
    <>
      <h1 className="text-2xl font-semibold">Import a statement</h1>
      <p className="mt-1 text-muted">You check every row before anything reaches your ledger.</p>

      <div className="mt-8 max-w-md">
        {accounts.isPending && <p className="text-muted">Loading…</p>}
        <ErrorMessage error={accounts.error} />
        {accounts.data?.length === 0 && (
          <p>
            First,{' '}
            <Link to="/settings/accounts" className="font-medium text-accent underline underline-offset-4">
              add the bank account
            </Link>{' '}
            this statement belongs to.
          </p>
        )}
        {accounts.data && accounts.data.length > 0 && <UploadForm accounts={accounts.data} />}
      </div>

      <History />
    </>
  )
}

function UploadForm({ accounts }: { accounts: BankAccount[] }) {
  const upload = useUpload()
  const navigate = useNavigate()

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    upload.mutate(new FormData(event.currentTarget), { onSuccess: (created) => navigate(`/imports/${created.id}`) })
  }

  return (
    <form onSubmit={submit} className="space-y-5">
      <SelectField label="Account" name="bank_account_id" required error={fieldError(upload.error, 'bank_account_id')}>
        {accounts.map((account) => (
          <option key={account.id} value={account.id} disabled={!account.bank.can_import}>
            {account.nickname}
            {account.last_four && `, ends in ${account.last_four}`}
            {!account.bank.can_import && ` (${account.bank.name} can’t be read yet)`}
          </option>
        ))}
      </SelectField>
      <TextField
        label="Statement PDF"
        name="file"
        type="file"
        accept="application/pdf"
        required
        hint="The file is read and then thrown away. It is never saved."
        error={fieldError(upload.error, 'file')}
      />
      <TextField
        label="PDF password (if it has one)"
        name="password"
        type="password"
        autoComplete="off"
        hint="Used once to open the file, never saved."
        error={fieldError(upload.error, 'password')}
      />
      <ErrorMessage error={upload.error} />
      <Button type="submit" disabled={upload.isPending}>
        {upload.isPending ? 'Opening…' : 'Read statement'}
      </Button>
    </form>
  )
}

function History() {
  const [page, setPage] = useState(1)
  const imports = useImports(page)

  if (imports.isError) return <ErrorMessage error={imports.error} />
  if (!imports.data || imports.data.items.length === 0) return null

  return (
    <section className="mt-12">
      <h2 className="text-lg font-semibold">Your statements</h2>
      <table className="list-table mt-3 w-full text-left text-sm">
        <thead className="text-muted">
          <tr className="border-b border-line">
            <th className="py-2 pr-4 font-medium">Account</th>
            <th className="py-2 pr-4 font-medium">Period</th>
            <th className="py-2 pr-4 text-right font-medium">New rows</th>
            <th className="py-2 pr-4 font-medium">Status</th>
            <th className="py-2">
              <span className="sr-only">Open</span>
            </th>
          </tr>
        </thead>
        <tbody>
          {imports.data.items.map((item) => (
            <tr key={item.id} className="border-b border-line">
              <td className="py-3 pr-4 break-words max-md:font-medium">{item.account.nickname}</td>
              <td data-label="Period" className="py-3 pr-4 whitespace-nowrap">
                {item.period_start && item.period_end ? `${formatDate(item.period_start)} to ${formatDate(item.period_end)}` : 'Not known'}
              </td>
              <td data-label="New rows" className="py-3 pr-4 text-right tabular-nums">{item.new_rows}</td>
              <td data-label="Status" className="py-3 pr-4">{statusText[item.status]}</td>
              <td data-place="end" className="py-3 text-right">
                <Link to={`/imports/${item.id}`} className="font-medium text-accent underline underline-offset-4">
                  {item.status === 'ready' ? 'Review' : 'Open'}
                </Link>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      <Pager meta={imports.data.meta} onChange={setPage} />
    </section>
  )
}
