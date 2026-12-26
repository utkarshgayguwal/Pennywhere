/** Turns "2026-04-01" into "01/04/2026". Dates stay text, so a time zone can never move them by a day. */
export function formatDate(date: string): string {
  return date.split('-').reverse().join('/')
}
