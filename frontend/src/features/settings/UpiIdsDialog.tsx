import type { FormEvent } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { useChange, useUpiIds, type BankAccount } from './data'

export function UpiIdsDialog({ account, onClose }: { account: BankAccount; onClose: () => void }) {
  const ids = useUpiIds(account.id)
  const add = useChange('bank-accounts')
  const remove = useChange('bank-accounts')
  const mark = useChange('bank-accounts')
  const path = `/${account.id}/upi-ids`
  const earlier = ids.data?.earlier_payments ?? 0

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    add.mutate({ method: 'POST', path, body: { upi_id: String(new FormData(form).get('upi_id')) } }, { onSuccess: () => form.reset() })
  }

  return (
    <Dialog title={`UPI IDs of ${account.nickname}`} onClose={onClose}>
      <p className="text-sm text-muted">Save your own UPI IDs that pay into this account. A payment to one of them from your other accounts is then a transfer, not spending. They are stored encrypted.</p>
      <ErrorMessage error={ids.error} />
      {ids.isPending && <p className="mt-5 text-muted">Loading…</p>}
      {ids.data && ids.data.upi_ids.length > 0 && (
        <ul className="mt-5 border-t border-line text-sm">
          {ids.data.upi_ids.map((item) => (
            <li key={item.id} className="flex items-center justify-between gap-3 border-b border-line py-1">
              <span className="min-w-0 break-all">{item.upi_id}</span>
              <Button look="danger" aria-label={`Remove ${item.upi_id}`} disabled={remove.isPending} onClick={() => remove.mutate({ method: 'DELETE', path: `${path}/${item.id}` })}>
                Remove
              </Button>
            </li>
          ))}
        </ul>
      )}
      <ErrorMessage error={remove.error} />

      {earlier > 0 && (
        <div className="mt-5 rounded-md border border-line p-4 text-sm">
          <p>
            {earlier === 1 ? '1 payment in your ledger was' : `${earlier} payments in your ledger were`} made with these UPI IDs, but {earlier === 1 ? 'is' : 'are'} not marked as {earlier === 1 ? 'a transfer' : 'transfers'}.
          </p>
          <Button look="secondary" className="mt-3" disabled={mark.isPending} onClick={() => mark.mutate({ method: 'POST', path: `${path}/earlier` })}>
            {earlier === 1 ? 'Mark it as a transfer' : `Mark all ${earlier} as transfers`}
          </Button>
          <ErrorMessage error={mark.error} />
        </div>
      )}

      <form onSubmit={submit} className="mt-5 space-y-5">
        <TextField
          label="Add a UPI ID"
          name="upi_id"
          required
          maxLength={255}
          autoComplete="off"
          autoCapitalize="none"
          spellCheck={false}
          placeholder="name@bank"
          hint="Your UPI app shows it in your profile."
          error={fieldError(add.error, 'upi_id')}
        />
        <ErrorMessage error={add.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Close
          </Button>
          <Button type="submit" disabled={add.isPending}>
            Save UPI ID
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
