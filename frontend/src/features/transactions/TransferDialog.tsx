import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import type { BankAccount } from '../settings/data'
import { useTransfer, type Transaction } from './data'

export function TransferDialog({ item, accounts, onClose }: { item: Transaction; accounts: BankAccount[]; onClose: () => void }) {
  const transfer = useTransfer()
  const others = accounts.filter((account) => account.id !== item.account.id)
  const isOut = item.direction === 'out'

  return (
    <Dialog title="Transfer between your accounts" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          transfer.mutate({ id: item.id, accountId: Number(new FormData(event.currentTarget).get('bank_account_id')) }, { onSuccess: onClose })
        }}
      >
        <p className="text-sm">
          {formatRupees(item.amount)} {isOut ? 'left' : 'reached'} {item.account.nickname} on {formatDate(item.date)}. It will not count as {isOut ? 'spending' : 'income'}.
        </p>
        {others.length === 0 ? (
          <p className="text-sm">
            You have added only this account.{' '}
            <Link to="/settings/accounts" className="font-medium text-accent underline underline-offset-4">
              Add your other account
            </Link>{' '}
            first.
          </p>
        ) : (
          <SelectField
            label={isOut ? 'Where did it go?' : 'Where did it come from?'}
            name="bank_account_id"
            required
            defaultValue={others.length === 1 ? others[0].id : ''}
            hint="If that bank’s statement is not imported yet, its row is matched when you import it."
            error={fieldError(transfer.error, 'bank_account_id')}
          >
            <option value="" disabled>
              Choose an account
            </option>
            {others.map((account) => (
              <option key={account.id} value={account.id}>
                {account.nickname}
              </option>
            ))}
          </SelectField>
        )}
        <ErrorMessage error={transfer.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          {others.length > 0 && (
            <Button type="submit" disabled={transfer.isPending}>
              Save as transfer
            </Button>
          )}
        </div>
      </form>
    </Dialog>
  )
}
