import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount } from '../../lib/money'
import { useChangePerson, type Person } from './data'

type Side = 'none' | 'they' | 'me'

export function PersonDialog({ person, onClose }: { person: Person | null; onClose: () => void }) {
  const change = useChangePerson()
  const opening = person?.opening ?? '0.00'
  const [side, setSide] = useState<Side>(opening === '0.00' ? 'none' : opening.startsWith('-') ? 'me' : 'they')
  const path = person ? `/${person.id}` : ''

  return (
    <Dialog title={person ? 'Edit person' : 'Add person'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          const amount = cleanAmount(String(form.get('opening') ?? '')).replace(/^-/, '')
          const body = { name: String(form.get('name')).trim(), opening: side === 'none' ? null : side === 'me' ? `-${amount}` : amount }
          change.mutate({ method: person ? 'PATCH' : 'POST', path, body }, { onSuccess: onClose })
        }}
      >
        <TextField label="Name" name="name" required maxLength={60} autoComplete="off" defaultValue={person?.name} error={fieldError(change.error, 'name')} />
        <SelectField
          label="Was anything owed before your records start?"
          value={side}
          onChange={(event) => setSide(event.target.value as Side)}
          hint="Only for money that no payment in the app shows."
        >
          <option value="none">No</option>
          <option value="they">They owed me</option>
          <option value="me">I owed them</option>
        </SelectField>
        {side !== 'none' && (
          <TextField
            label="How much? (₹)"
            name="opening"
            inputMode="decimal"
            autoComplete="off"
            required
            defaultValue={opening === '0.00' ? undefined : opening.replace('-', '')}
            error={fieldError(change.error, 'opening')}
          />
        )}
        <ErrorMessage error={change.error} />
        <div className="flex gap-2">
          {person && person.payments === 0 && (
            <Button look="danger" disabled={change.isPending} onClick={() => change.mutate({ method: 'DELETE', path }, { onSuccess: onClose })}>
              Remove person
            </Button>
          )}
          <Button look="secondary" className="ml-auto" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save person
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
