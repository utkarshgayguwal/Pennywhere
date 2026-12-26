import { addSlashes, formatDate, parseDate } from './date'

test('shows the day first', () => {
  expect(formatDate('2026-04-01')).toBe('01/04/2026')
})

test('reads a typed date with the day first', () => {
  expect(parseDate('01/11/2026')).toBe('2026-11-01')
  expect(parseDate('1-4-2026')).toBe('2026-04-01')
  expect(parseDate('29/02/2028')).toBe('2028-02-29')
})

test('refuses unfinished dates and days that do not exist', () => {
  for (const text of ['', '01/11', '01/11/20', '01/11/0002', '11/30/2026', '31/04/2026', '29/02/2026', '00/01/2026']) {
    expect(parseDate(text)).toBeNull()
  }
})

test('adds the slashes while digits are typed', () => {
  let text = ''
  for (const digit of '01112026') text = addSlashes(text + digit)
  expect(text).toBe('01/11/2026')
  expect(addSlashes('01112026')).toBe('01/11/2026')
  expect(addSlashes('01//')).toBe('01/')
  expect(addSlashes('1/4/2026')).toBe('1/4/2026')
})
