import { expect, test } from 'vitest'
import type { HistoryEntry } from './data'
import { describe as sentence } from './history'

const entry = (action: HistoryEntry['action'], changes: HistoryEntry['changes'] = {}): HistoryEntry => ({
  id: 1,
  action,
  changes,
  transaction: null,
  created_at: '2026-05-01T10:00:00Z',
})

test('each change is one plain sentence', () => {
  expect(sentence(entry('month_reopened', { reason: 'Wrong category' }))).toBe('You reopened the month: Wrong category')
  expect(sentence(entry('category_changed', { from: 'Uncategorized', to: 'Mess' }))).toBe('Moved from Uncategorized to Mess.')
  expect(sentence(entry('entry_removed', { description: 'Vegetables', amount: '200.00' }))).toBe('You deleted an entry: Vegetables, ₹200.00.')
  expect(sentence(entry('opening_balance_changed', { account: 'Savings', balance: '150000.50' }))).toBe('The opening balance of Savings became ₹1,50,000.50.')
})
