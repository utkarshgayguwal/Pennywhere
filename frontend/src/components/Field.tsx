import { useEffect, useId, useRef, useState, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes } from 'react'
import { addSlashes, formatDate, parseDate } from '../lib/date'

type Shared = { label: string; hint?: string; error?: string }

const control = 'w-full rounded-md border border-control bg-surface px-3 py-2 text-base text-ink aria-invalid:border-danger'

function Wrapper({ id, label, hint, error, children }: Shared & { id: string; children: ReactNode }) {
  return (
    <div>
      <label htmlFor={id} className="mb-1 block text-sm font-medium">
        {label}
      </label>
      {children}
      {(error ?? hint) && (
        <p id={`${id}-note`} className={`mt-1 text-sm ${error ? 'text-danger' : 'text-muted'}`}>
          {error ?? hint}
        </p>
      )}
    </div>
  )
}

function describe(id: string, { hint, error }: Shared) {
  return { id, 'aria-invalid': error ? true : undefined, 'aria-describedby': error || hint ? `${id}-note` : undefined }
}

export function TextField({ label, hint, error, ...props }: Shared & InputHTMLAttributes<HTMLInputElement>) {
  const id = useId()
  const shared = { label, hint, error }
  return (
    <Wrapper id={id} {...shared}>
      <input {...props} {...describe(id, shared)} className={control} />
    </Wrapper>
  )
}

export function SelectField({ label, hint, error, children, ...props }: Shared & SelectHTMLAttributes<HTMLSelectElement>) {
  const id = useId()
  const shared = { label, hint, error }
  return (
    <Wrapper id={id} {...shared}>
      <select {...props} {...describe(id, shared)} className={control}>
        {children}
      </select>
    </Wrapper>
  )
}

type DateProps = Shared & { value: string; onChange: (date: string) => void; min?: string; max?: string }

/**
 * A date as dd/mm/yyyy, like everywhere else in the app. The browser's own date field follows the browser's language
 * and can't be told otherwise, so only its calendar is used. Dates go in and out as "2026-04-01", or "" for none, and
 * a half-typed date is not passed on.
 */
export function DateField({ label, hint, error, value, onChange, min, max }: DateProps) {
  const id = useId()
  const input = useRef<HTMLInputElement>(null)
  const calendar = useRef<HTMLInputElement>(null)
  const [text, setText] = useState(formatDate(value))
  const [known, setKnown] = useState(value)
  const [isLeft, setIsLeft] = useState(false)

  // The value also changes from outside, such as with "Clear all filters".
  if (value !== known) {
    setKnown(value)
    if ((text === '' ? '' : parseDate(text)) !== value) setText(formatDate(value))
  }

  const problem = text !== '' && parseDate(text) === null ? 'Enter a real date as dd/mm/yyyy.' : ''
  // Keeps a form from being saved without the date.
  useEffect(() => input.current?.setCustomValidity(problem), [problem])

  function type(next: string) {
    setText(next)
    setIsLeft(false)
    const date = next === '' ? '' : parseDate(next)
    if (date !== null && date !== value) onChange(date)
  }

  const shared = { label, hint, error: error ?? (isLeft && problem ? problem : undefined) }
  return (
    <Wrapper id={id} {...shared}>
      <div className="relative">
        <input
          {...describe(id, shared)}
          ref={input}
          inputMode="numeric"
          autoComplete="off"
          placeholder="dd/mm/yyyy"
          className={`${control} pr-11 tabular-nums placeholder:text-muted`}
          value={text}
          onChange={(event) => {
            const { value: typed, selectionStart } = event.target
            // Only while typing at the end. Otherwise a slash could not be deleted.
            type(typed.length > text.length && selectionStart === typed.length ? addSlashes(typed) : typed)
          }}
          onBlur={() => {
            setIsLeft(true)
            const date = parseDate(text)
            if (date) setText(formatDate(date))
          }}
        />
        <input
          ref={calendar}
          type="date"
          tabIndex={-1}
          aria-hidden
          className="pointer-events-none absolute inset-0 size-full opacity-0"
          value={value}
          min={min}
          max={max}
          onChange={(event) => type(formatDate(event.target.value))}
        />
        <button
          type="button"
          aria-label={`Open calendar: ${label}`}
          className="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-md text-muted hover:text-ink"
          onClick={() => calendar.current?.showPicker()}
        >
          <svg viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" aria-hidden>
            <rect x="4" y="5.5" width="16" height="14.5" rx="2" />
            <path d="M4 10.5h16M8.5 3.5v4M15.5 3.5v4" />
          </svg>
        </button>
      </div>
    </Wrapper>
  )
}
