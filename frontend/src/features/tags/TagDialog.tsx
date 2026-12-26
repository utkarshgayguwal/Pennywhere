import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { useTagging, useTags, type Tagging } from './data'

export function TagDialog({ target, onClose, onSaved }: { target: Tagging; onClose: () => void; onSaved?: () => void }) {
  const tags = useTags()
  const save = useTagging()
  const isMany = Array.isArray(target)
  const [chosen, setChosen] = useState<string[]>(isMany ? [] : target.tags.map((tag) => tag.name))
  const [typed, setTyped] = useState('')
  const name = typed.trim()

  return (
    <Dialog title={isMany ? `Add tags to ${target.length} ${target.length === 1 ? 'payment' : 'payments'}` : 'Tags of this payment'} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const isNew = name !== '' && !chosen.some((other) => other.toLowerCase() === name.toLowerCase())
          save.mutate(
            { target, tags: isNew ? [...chosen, name] : chosen },
            {
              onSuccess: () => {
                onSaved?.()
                onClose()
              },
            },
          )
        }}
      >
        <p className="text-sm break-words">
          {isMany ? 'They keep the tags they already have.' : `${target.narration}, ${formatRupees(target.amount)} on ${formatDate(target.date)}`}
        </p>
        {tags.data && tags.data.length > 0 && (
          <fieldset>
            <legend className="mb-1 text-sm font-medium">Your tags</legend>
            <div className="max-h-56 overflow-y-auto">
              {tags.data.map((tag) => (
                <label key={tag.id} className="flex items-start gap-3 py-1.5 text-sm">
                  <input
                    type="checkbox"
                    className="mt-0.5 size-4 shrink-0 accent-accent"
                    checked={chosen.includes(tag.name)}
                    onChange={(event) => setChosen((old) => (event.target.checked ? [...old, tag.name] : old.filter((other) => other !== tag.name)))}
                  />
                  <span className="min-w-0 break-words">{tag.name}</span>
                </label>
              ))}
            </div>
          </fieldset>
        )}
        <TextField label="New tag" maxLength={50} autoComplete="off" value={typed} onChange={(event) => setTyped(event.target.value)} hint="Such as “Goa trip” or “Diwali”." />
        <ErrorMessage error={tags.error ?? save.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={save.isPending || (isMany && chosen.length === 0 && name === '')}>
            Save tags
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
