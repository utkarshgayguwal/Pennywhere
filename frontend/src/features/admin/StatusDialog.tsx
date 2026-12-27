import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { ErrorMessage } from '../../components/Message'
import { useChangeStatus, type UserSummary } from './data'

/** Asks before keeping a user out, or letting them in again. */
export function StatusDialog({ user, onClose }: { user: UserSummary; onClose: () => void }) {
  const change = useChangeStatus()
  const isActive = user.status === 'active'

  return (
    <Dialog title={isActive ? `Suspend ${user.name}?` : `Let ${user.name} in again?`} onClose={onClose}>
      <p className="text-sm">
        {isActive
          ? 'They are signed out and can’t sign in until you let them in again. Their data stays as it is. Anything they allowed an admin to see ends too.'
          : 'They can sign in again and find everything as they left it.'}
      </p>
      <div className="mt-5 space-y-4">
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button
            look={isActive ? 'danger' : undefined}
            className={isActive ? 'border border-danger px-4 py-2' : undefined}
            disabled={change.isPending}
            onClick={() => change.mutate({ userId: user.id, status: isActive ? 'suspended' : 'active' }, { onSuccess: onClose })}
          >
            {isActive ? 'Suspend user' : 'Let in again'}
          </Button>
        </div>
      </div>
    </Dialog>
  )
}
