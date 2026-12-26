import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { useSaveView, type Screen } from './data'

type Props = { screen: Screen; filters: Record<string, string>; label: string; note: string }

/** A button that keeps the filters on screen under a name. */
export function SaveView({ screen, filters, label, note }: Props) {
  const save = useSaveView()
  const [isOpen, setIsOpen] = useState(false)
  const nameError = fieldError(save.error, 'name')
  const close = () => {
    setIsOpen(false)
    save.reset()
  }

  return (
    <>
      <Button look="secondary" onClick={() => setIsOpen(true)}>
        {label}
      </Button>
      {isOpen && (
        <Dialog title={save.isSuccess ? 'Saved' : label} onClose={close}>
          {save.isSuccess ? (
            <div className="space-y-5 text-sm">
              <p className="break-words">
                You find “{save.data.name}” under{' '}
                <Link to="/reports" className="font-medium text-accent underline underline-offset-4">
                  Reports
                </Link>
                .
              </p>
              <div className="flex justify-end">
                <Button onClick={close}>Close</Button>
              </div>
            </div>
          ) : (
            <form
              className="space-y-5"
              onSubmit={(event) => {
                event.preventDefault()
                save.mutate({ screen, filters, name: String(new FormData(event.currentTarget).get('name')) })
              }}
            >
              <TextField label="Name" name="name" required maxLength={60} autoComplete="off" hint={note} error={nameError} />
              {!nameError && <ErrorMessage error={save.error} />}
              <div className="flex justify-end gap-2">
                <Button look="secondary" onClick={close}>
                  Cancel
                </Button>
                <Button type="submit" disabled={save.isPending}>
                  Save
                </Button>
              </div>
            </form>
          )}
        </Dialog>
      )}
    </>
  )
}
