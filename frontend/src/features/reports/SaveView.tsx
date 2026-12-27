import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { SelectField, TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { dayName, periodName, today } from '../../lib/period'
import { useSaveView, type Screen } from './data'
import { datesOf, isMoving, movingDates, withoutDates, type MovingDates } from './movingDates'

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
                const form = new FormData(event.currentTarget)
                const dates = String(form.get('dates') ?? '')
                save.mutate({ screen, filters: isMoving(dates) ? withoutDates(filters, dates) : filters, name: String(form.get('name')) })
              }}
            >
              <TextField label="Name" name="name" required maxLength={60} autoComplete="off" hint={note} error={nameError} />
              {screen === 'transactions' && (
                <SelectField label="Which dates?" name="dates" hint="Dates that move along are worked out again each time you open the list.">
                  <option value="">{fixedDates(filters)}</option>
                  <optgroup label="Move along">
                    {(Object.keys(movingDates) as MovingDates[]).map((range) => (
                      <option key={range} value={range}>
                        {movingDates[range]} (now {periodName(datesOf(range, today()))})
                      </option>
                    ))}
                  </optgroup>
                </SelectField>
              )}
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

/** The dates in the filters, which stay as they are. */
function fixedDates({ from, to }: Record<string, string | undefined>): string {
  if (from && to) return `Always ${periodName({ from, to })}`
  if (from) return `Always from ${dayName(from)}`
  if (to) return `Always until ${dayName(to)}`
  return 'All dates'
}
