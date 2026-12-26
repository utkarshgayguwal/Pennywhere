import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { ErrorMessage } from '../../components/Message'
import { formatRupees } from '../../lib/money'
import { RepeatFields } from '../recurring/RepeatFields'
import { useChange } from '../settings/data'
import type { Transaction } from './data'

export function RepeatDialog({ item, onClose }: { item: Transaction; onClose: () => void }) {
  const change = useChange('recurring')

  return (
    <Dialog title="Mark as recurring" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const frequency = new FormData(event.currentTarget).get('frequency')
          change.mutate({ method: 'POST', body: { transaction_id: item.id, frequency } }, { onSuccess: onClose })
        }}
      >
        <p className="text-sm break-words">
          {item.merchant?.name}, {formatRupees(item.amount)}. The next payment of about this amount is recognised by itself.
        </p>
        <RepeatFields frequency="monthly" />
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Mark as recurring
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
