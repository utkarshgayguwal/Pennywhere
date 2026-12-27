import type { ButtonHTMLAttributes } from 'react'

type Look = 'primary' | 'secondary' | 'quiet' | 'danger'

const looks: Record<Look, string> = {
  primary: 'bg-accent text-accent-ink px-4 py-2 hover:opacity-90 pointer-coarse:min-h-11',
  secondary: 'border border-control px-4 py-2 hover:bg-selected pointer-coarse:min-h-11',
  quiet: 'px-2 py-1 pointer-coarse:px-3 text-muted hover:bg-selected hover:text-ink',
  danger: 'px-2 py-1 pointer-coarse:px-3 text-danger hover:bg-selected',
}

export function Button({ look = 'primary', className = '', ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { look?: Look }) {
  return (
    <button
      type="button"
      className={`rounded-md text-sm font-medium whitespace-nowrap transition-[scale] duration-100 ease-out active:not-disabled:scale-97 motion-reduce:transition-none disabled:cursor-not-allowed disabled:opacity-50 ${looks[look]} ${className}`}
      {...props}
    />
  )
}
