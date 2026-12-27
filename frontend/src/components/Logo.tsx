/** A map pin with a coin in it, because the app shows where every penny went. public/favicon.svg is the same picture. */
export function Logo() {
  return (
    <span className="flex items-center gap-2.5 font-semibold">
      <svg viewBox="0 0 32 32" className="size-7 shrink-0" aria-hidden>
        <rect width="32" height="32" rx="7" fill="var(--accent)" />
        <path d="M16 5a9 9 0 0 0-9 9c0 6.6 9 13.5 9 13.5s9-6.9 9-13.5a9 9 0 0 0-9-9Z" fill="var(--accent-ink)" />
        <circle cx="16" cy="14" r="4.25" fill="none" stroke="var(--accent)" strokeWidth="2.25" />
      </svg>
      Pennywhere
    </span>
  )
}
