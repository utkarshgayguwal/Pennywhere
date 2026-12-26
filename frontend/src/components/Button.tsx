import type { ButtonHTMLAttributes } from 'react'

type Look = 'primary' | 'secondary' | 'quiet' | 'danger'

const looks: Record<Look, string> = {
  primary: 'bg-accent text-accent-ink px-4 py-2 hover:opacity-90',
  secondary: 'border border-control px-4 py-2 hover:bg-selected',
  quiet: 'px-2 py-1 text-muted hover:bg-selected hover:text-ink',
  danger: 'px-2 py-1 text-danger hover:bg-selected',
}

export function Button({ look = 'primary', className = '', ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { look?: Look }) {
  return (
    <button
      type="button"
      className={`rounded-md text-sm font-medium whitespace-nowrap disabled:cursor-not-allowed disabled:opacity-50 ${looks[look]} ${className}`}
      {...props}
    />
  )
}
