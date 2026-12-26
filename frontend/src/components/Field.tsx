import { useId, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes } from 'react'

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
