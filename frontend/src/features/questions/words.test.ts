import { expect, test } from 'vitest'
import type { Line } from './data'
import { differenceText, lineName, otherWay } from './words'

const line: Line = { name: 'Food', verb: 'spent', amount: '200.00', money_in: '0.00', money_out: '200.00', is_net: true, from: '2026-05-01', to: '2026-05-31', is_running: false, filters: {} }

test('a line names what it is about and when', () => {
  expect(lineName(line)).toBe('Food, May 2026')
  expect(lineName({ ...line, name: null })).toBe('May 2026')
  expect(lineName({ ...line, name: null, from: null, to: null })).toBe('All records')
})

test('money that came back is told only when there is some', () => {
  expect(otherWay(line)).toBeNull()
  expect(otherWay({ ...line, money_in: '50.00', money_out: '250.00' })).toBe('₹250.00 went out and ₹50.00 came back.')
  expect(otherWay({ ...line, verb: 'paid', is_net: false, money_in: '50.00' })).toBe('They also paid you ₹50.00. It is not taken off.')
  expect(otherWay({ ...line, verb: 'received', is_net: false, money_out: '70.00' })).toBe('You also paid them ₹70.00. It is not taken off.')
})

test('a difference names the periods, or the two things', () => {
  const april = { ...line, from: '2026-04-01', to: '2026-04-30' }
  expect(differenceText(line, april, '-1234.50')).toBe('₹1,234.50 less for May 2026 than for Apr 2026.')
  expect(differenceText(line, { ...line, name: 'Travel' }, '10.00')).toBe('₹10.00 more for Food than for Travel.')
  expect(differenceText(line, april, '0.00')).toBe('Both are the same.')
})
