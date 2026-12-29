import { useState, type FormEvent } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { DateField, SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { PageHeader } from '../../components/PageHeader'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { cleanAmount, formatRupees } from '../../lib/money'
import { useBankAccounts, useBanks, useChange, type BankAccount } from './data'
import { UpiIdsDialog } from './UpiIdsDialog'

export function AccountsPage() {
  const accounts = useBankAccounts()
  const [editing, setEditing] = useState<BankAccount | 'new' | null>(null)
  const [deleting, setDeleting] = useState<BankAccount | null>(null)
  const [showingIds, setShowingIds] = useState<BankAccount | null>(null)

  return (
    <>
      <PageHeader title="Bank accounts" note="Each statement you import will belong to one of these.">
        <Button onClick={() => setEditing('new')}>Add account</Button>
      </PageHeader>

      <div className="mt-8">
        {accounts.isPending && <p className="text-muted">Loading…</p>}
        <ErrorMessage error={accounts.error} />
        {accounts.data?.length === 0 && <p>No accounts yet. Add the bank account whose statement you want to import first.</p>}
        {accounts.data && accounts.data.length > 0 && (
          <table className="list-table w-full text-left text-sm">
            <thead className="text-muted">
              <tr className="border-b border-line">
                <th className="py-2 pr-4 font-medium">Account</th>
                <th className="py-2 pr-4 font-medium">Bank</th>
                <th className="py-2 pr-4 text-right font-medium">Opening balance</th>
                <th className="py-2">
                  <span className="sr-only">Actions</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {accounts.data.map((account) => (
                <tr key={account.id} className="border-b border-line">
                  <td data-place="wide" className="py-3 pr-4 break-words">
                    <span className="font-medium">{account.nickname}</span>
                    {account.last_four && <span className="block text-muted">Ends in {account.last_four}</span>}
                  </td>
                  <td data-label="Bank" className="py-3 pr-4">{account.bank.name}</td>
                  <td data-label="Opening balance" className="py-3 pr-4 text-right tabular-nums">
                    <span>
                      {formatRupees(account.opening_balance)}
                      {account.opening_date && <span className="block text-muted">on {formatDate(account.opening_date)}</span>}
                    </span>
                  </td>
                  <td data-place="wide" className="py-3 text-right whitespace-nowrap max-md:-ml-2">
                    <Button look="quiet" aria-label={`UPI IDs of ${account.nickname}`} onClick={() => setShowingIds(account)}>
                      UPI IDs
                    </Button>
                    <Button look="quiet" aria-label={`Edit ${account.nickname}`} onClick={() => setEditing(account)}>
                      Edit
                    </Button>
                    <Button look="danger" aria-label={`Delete ${account.nickname}`} onClick={() => setDeleting(account)}>
                      Delete
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {editing && <AccountDialog account={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />}
      {showingIds && <UpiIdsDialog account={showingIds} onClose={() => setShowingIds(null)} />}
      {deleting && <DeleteDialog account={deleting} onClose={() => setDeleting(null)} />}
    </>
  )
}

function AccountDialog({ account, onClose }: { account: BankAccount | null; onClose: () => void }) {
  const banks = useBanks()
  const change = useChange('bank-accounts')
  const [openingDate, setOpeningDate] = useState(account?.opening_date ?? '')

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    const text = (name: string) => String(form.get(name) ?? '').trim()
    const accountNumber = text('account_number').replace(/\s/g, '')

    change.mutate(
      {
        method: account ? 'PATCH' : 'POST',
        path: account ? `/${account.id}` : '',
        body: {
          bank_id: text('bank_id'),
          nickname: text('nickname'),
          ...(account?.opening_locked
            ? {}
            : { opening_balance: cleanAmount(text('opening_balance')) || '0', opening_date: openingDate || null }),
          // The saved number is never sent back to the browser, so blank means "leave it as it is".
          ...(accountNumber ? { account_number: accountNumber } : {}),
        },
      },
      { onSuccess: onClose },
    )
  }

  return (
    <Dialog title={account ? 'Edit account' : 'Add account'} onClose={onClose}>
      <ErrorMessage error={banks.error} />
      {banks.data && (
        <form onSubmit={submit} className="space-y-5">
          <SelectField label="Bank" name="bank_id" required defaultValue={account?.bank.id ?? ''} error={fieldError(change.error, 'bank_id')}>
            <option value="" disabled>
              Choose a bank
            </option>
            {banks.data.map((bank) => (
              <option key={bank.id} value={bank.id}>
                {bank.name}
              </option>
            ))}
          </SelectField>
          <TextField
            label="Name"
            name="nickname"
            required
            maxLength={100}
            defaultValue={account?.nickname}
            hint="Anything you’ll recognise, such as “Salary account”."
            error={fieldError(change.error, 'nickname')}
          />
          <TextField
            label="Account number (optional)"
            name="account_number"
            inputMode="numeric"
            autoComplete="off"
            hint={account?.last_four ? `Saved, ends in ${account.last_four}. Leave blank to keep it.` : 'Stored encrypted. Only the last four digits are shown.'}
            error={fieldError(change.error, 'account_number')}
          />
          {account?.opening_locked ? (
            <p className="text-sm text-muted">The opening balance, {formatRupees(account.opening_balance)}, comes from your first statement.</p>
          ) : (
            <>
              <TextField
                label="Opening balance (₹)"
                name="opening_balance"
                inputMode="decimal"
                defaultValue={account?.opening_balance ?? '0'}
                hint="What was in the account just before your first statement."
                error={fieldError(change.error, 'opening_balance')}
              />
              <DateField
                label="Opening balance date (optional)"
                value={openingDate}
                onChange={setOpeningDate}
                error={fieldError(change.error, 'opening_date')}
              />
            </>
          )}
          <ErrorMessage error={change.error} />
          <div className="flex justify-end gap-2">
            <Button look="secondary" onClick={onClose}>
              Cancel
            </Button>
            <Button type="submit" disabled={change.isPending}>
              Save account
            </Button>
          </div>
        </form>
      )}
    </Dialog>
  )
}

function DeleteDialog({ account, onClose }: { account: BankAccount; onClose: () => void }) {
  const change = useChange('bank-accounts')
  return (
    <Dialog title={`Delete ${account.nickname}?`} onClose={onClose}>
      <p>This removes the account and its saved number. It can’t be undone.</p>
      <ErrorMessage error={change.error} />
      <div className="mt-6 flex justify-end gap-2">
        <Button look="secondary" onClick={onClose}>
          Cancel
        </Button>
        <Button
          look="danger"
          className="border border-danger px-4 py-2"
          disabled={change.isPending}
          onClick={() => change.mutate({ method: 'DELETE', path: `/${account.id}` }, { onSuccess: onClose })}
        >
          Delete account
        </Button>
      </div>
    </Dialog>
  )
}
