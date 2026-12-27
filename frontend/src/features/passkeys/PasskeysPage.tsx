import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { momentName, momentTime } from '../../lib/date'
import { canUsePasskeys, deviceName, passkeyProblem, useAddPasskey, useChangePasskey, usePasskeys, type Passkey } from './data'

export function PasskeysPage() {
  const passkeys = usePasskeys()
  const [isAdding, setIsAdding] = useState(false)
  const [renaming, setRenaming] = useState<Passkey | null>(null)
  const [removing, setRemoving] = useState<Passkey | null>(null)

  return (
    <>
      <h1 className="text-2xl font-semibold">Passkeys</h1>
      <p className="mt-1 max-w-prose text-muted">Sign in with your fingerprint, your face or the PIN of your device instead of a password. Your password keeps working.</p>
      <div className="mt-6 max-w-3xl">
        {canUsePasskeys() ? (
          <Button onClick={() => setIsAdding(true)}>Add a passkey</Button>
        ) : (
          <p>This browser can’t use passkeys here. They need an up-to-date browser and an address that starts with https.</p>
        )}
        <div className="mt-6">
          <ErrorMessage error={passkeys.error} />
          {passkeys.isPending && <p className="text-muted">Loading…</p>}
          {passkeys.data?.length === 0 && <p>You have no passkeys yet.</p>}
          <ul>
            {passkeys.data?.map((passkey) => (
              <li key={passkey.id} className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-line py-4">
                <div className="min-w-0">
                  <p className="font-medium break-words">{passkey.name}</p>
                  <p className="text-sm text-muted">
                    {passkey.kept_in && `Kept in ${passkey.kept_in}. `}Added on {momentName(passkey.created_at)}. {passkey.last_used_at ? `Last used on ${momentTime(passkey.last_used_at)}.` : 'Not used yet.'}
                  </p>
                </div>
                <span className="flex gap-1 max-sm:-ml-2">
                  <Button look="quiet" aria-label={`Rename ${passkey.name}`} onClick={() => setRenaming(passkey)}>
                    Rename
                  </Button>
                  <Button look="danger" aria-label={`Remove ${passkey.name}`} onClick={() => setRemoving(passkey)}>
                    Remove
                  </Button>
                </span>
              </li>
            ))}
          </ul>
        </div>
      </div>
      {isAdding && <AddDialog onClose={() => setIsAdding(false)} />}
      {renaming && <RenameDialog passkey={renaming} onClose={() => setRenaming(null)} />}
      {removing && <RemoveDialog passkey={removing} onClose={() => setRemoving(null)} />}
    </>
  )
}

function AddDialog({ onClose }: { onClose: () => void }) {
  const add = useAddPasskey()
  const problem = passkeyProblem(add.error)

  return (
    <Dialog title="Add a passkey" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          add.mutate({ name: String(form.get('name')), password: String(form.get('password')) }, { onSuccess: onClose })
        }}
      >
        <TextField label="Name" name="name" required maxLength={60} autoComplete="off" defaultValue={deviceName()} hint="So that you know later which one it is." error={fieldError(add.error, 'name')} />
        <TextField
          label="Your password"
          name="password"
          type="password"
          required
          autoComplete="current-password"
          hint="So that nobody else can add one on your unlocked device."
          error={fieldError(add.error, 'password')}
        />
        {problem && (
          <p role="alert" className="text-sm text-danger">
            {problem}
          </p>
        )}
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={add.isPending}>
            {add.isPending ? 'Waiting for your device…' : 'Continue'}
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function RenameDialog({ passkey, onClose }: { passkey: Passkey; onClose: () => void }) {
  const change = useChangePasskey()

  return (
    <Dialog title="Rename passkey" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          change.mutate({ id: passkey.id, name: String(new FormData(event.currentTarget).get('name')) }, { onSuccess: onClose })
        }}
      >
        <TextField label="Name" name="name" required maxLength={60} autoComplete="off" defaultValue={passkey.name} error={fieldError(change.error, 'name')} />
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save name
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function RemoveDialog({ passkey, onClose }: { passkey: Passkey; onClose: () => void }) {
  const change = useChangePasskey()

  return (
    <Dialog title="Remove this passkey?" onClose={onClose}>
      <p className="text-sm break-words">“{passkey.name}” can’t be used to sign in any more. You can still sign in with your password.</p>
      <p className="mt-2 text-sm text-muted">Your device may keep offering it until you delete it there too, in its password settings.</p>
      <ErrorMessage error={change.error} />
      <div className="mt-5 flex justify-end gap-2">
        <Button look="secondary" onClick={onClose}>
          Cancel
        </Button>
        <Button disabled={change.isPending} onClick={() => change.mutate({ id: passkey.id }, { onSuccess: onClose })}>
          Remove passkey
        </Button>
      </div>
    </Dialog>
  )
}
