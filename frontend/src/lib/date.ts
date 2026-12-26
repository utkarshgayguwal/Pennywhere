/** Turns "2026-04-01" into "01/04/2026". Dates stay text, so a time zone can never move them by a day. */
export function formatDate(date: string): string {
  return date.split('-').reverse().join('/')
}

/** The day of a moment such as "2026-12-26T18:40:00Z", where the reader is: "27 Dec 2026" in India. Not for statement dates. */
export function momentName(moment: string): string {
  return new Date(moment).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}
