import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { ApiError, fieldError } from '../../lib/api'
import type { Scope } from '../access/data'
import { useAsk, type UserSummary } from './data'

/** Asks a user to show their money data. They answer on their Privacy screen. */
export function AskDialog({ user, onClose }: { user: UserSummary; onClose: () => void }) {
  const ask = useAsk()
  const [scope, setScope] = useState<Scope>(user.access.some((grant) => grant.status === 'active') ? 'transactions' : 'totals')
  const isAboutField = ask.error instanceof ApiError && ask.error.status === 422

  return (
    <Dialog title={`Ask ${user.name} for access`} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          ask.mutate({ userId: user.id, scope, reason: String(new FormData(event.currentTarget).get('reason')) }, { onSuccess: onClose })
        }}
      >
        <p className="text-sm">They choose what to show and for how long, can stop it at any time, and see each time you look.</p>
        <SelectField label="What do you need to see?" value={scope} onChange={(event) => setScope(event.target.value === 'totals' ? 'totals' : 'transactions')}>
          <option value="totals">Only totals</option>
          <option value="transactions">Totals and transactions</option>
        </SelectField>
        <TextField
          label="Why?"
          name="reason"
          required
          maxLength={500}
          autoComplete="off"
          hint="They read this before deciding."
          error={fieldError(ask.error, 'reason')}
        />
        {!isAboutField && <ErrorMessage error={ask.error} />}
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={ask.isPending}>
            Ask
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
