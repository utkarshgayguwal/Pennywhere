export type Count = { count: number; what: string }
/** By the address of the screen that has something waiting. */
export type Counts = Record<string, Count>

export function CountBadge({ of, className = '' }: { of: Count | undefined; className?: string }) {
  if (!of || of.count === 0) return null

  return (
    <span className={`min-w-5 rounded-full bg-accent px-1.5 py-0.5 text-center text-xs font-medium text-accent-ink ${className}`}>
      {of.count}
      <span className="sr-only"> {of.what}</span>
    </span>
  )
}
