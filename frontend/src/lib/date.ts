/** Turns "2026-04-01" into "01/04/2026". Dates stay text, so a time zone can never move them by a day. */
export function formatDate(date: string): string {
  return date.split('-').reverse().join('/')
}

/** The day of a moment such as "2026-12-26T18:40:00Z", where the reader is: "27 Dec 2026" in India. Not for statement dates. */
export function momentName(moment: string): string {
  return new Date(moment).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}

/** Turns a typed "1/4/2026" or "01-04-2026", day first, into "2026-04-01". Null when it is unfinished or no real day. */
export function parseDate(text: string): string | null {
  const parts = /^(\d{1,2})[/.-](\d{1,2})[/.-]((?:19|20)\d{2})$/.exec(text.trim())
  if (!parts) return null
  const [day, month, year] = [Number(parts[1]), Number(parts[2]), Number(parts[3])]
  // Day 0 of the next month is the last day of this one.
  if (month < 1 || month > 12 || day < 1 || day > new Date(Date.UTC(year, month, 0)).getUTCDate()) return null
  return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

/** Puts the slashes in while someone types only digits: "0104" becomes "01/04/". */
export function addSlashes(text: string): string {
  return text
    .replace(/^(\d{2})(?=\d|$)/, '$1/')
    .replace(/^(\d{2}\/\d{2})(?=\d|$)/, '$1/')
    .replace(/\/{2,}/g, '/')
}

/** The same with the time: "27 Dec 2026, 12:10 am". */
export function momentTime(moment: string): string {
  return `${momentName(moment)}, ${new Date(moment).toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' })}`
}
