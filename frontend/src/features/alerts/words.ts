import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { monthName, today } from '../../lib/period'
import type { AlertContent, AlertType } from './data'

/** What happened, and the screen where the user can look at it or change it. */
export function alertText(alert: AlertContent, now = today()): { text: string; link: string; linkName: string } {
  switch (alert.type) {
    case 'low_balance': {
      const { month, amount } = alert.facts
      const text = amount.startsWith('-')
        ? `Your bank accounts would run out in ${monthName(month)}, and be ${formatRupees(amount.slice(1))} short.`
        : `Your bank accounts would hold only ${formatRupees(amount)} at the end of ${monthName(month)}.`
      return { text, link: '/forecast', linkName: 'See the forecast' }
    }
    case 'payment_due': {
      const { name, date, amount } = alert.facts
      return { text: `${name} is due ${date === now ? 'today' : `on ${formatDate(date)}`}, about ${formatRupees(amount)}.`, link: '/recurring', linkName: 'See recurring payments' }
    }
    case 'budget': {
      const { name, month, period, used_percent, limit, over } = alert.facts
      const budget = `${name.replace(' > ', ' › ')} budget of ${formatRupees(limit)} for ${period === 'year' ? month.slice(0, 4) : monthName(month)}`
      const text = over === null ? `You have used ${used_percent}% of your ${budget}.` : `You are ${formatRupees(over)} over your ${budget}.`
      return { text, link: `/budgets?month=${month}`, linkName: 'See budgets' }
    }
    case 'large_payment': {
      const { name, date, amount } = alert.facts
      return {
        text: `A large payment of ${formatRupees(amount)}${name ? ` to ${name}` : ''} on ${formatDate(date)}. Was it yours?`,
        link: `/transactions?${new URLSearchParams({ from: date, to: date })}`,
        linkName: 'See that day',
      }
    }
    case 'price_rise': {
      const { name, date, amount, rise } = alert.facts
      return { text: `${name} cost ${formatRupees(rise)} more on ${formatDate(date)}: now ${formatRupees(amount)}.`, link: '/recurring', linkName: 'See recurring payments' }
    }
    case 'missed_payment':
      return {
        text: `${alert.facts.name} was due on ${formatDate(alert.facts.date)}, but it is not in your statement. Has it stopped?`,
        link: '/recurring',
        linkName: 'See recurring payments',
      }
    case 'goal_behind': {
      const { name, date, left, needed_per_month } = alert.facts
      const text = needed_per_month
        ? `You save too little for ${name}. It needs ${formatRupees(needed_per_month)} a month until ${formatDate(date)}.`
        : `The date for ${name} has passed, and ${formatRupees(left)} is still missing.`
      return { text, link: '/goals', linkName: 'See goals' }
    }
    case 'old_statement':
      return { text: `The newest payment in ${alert.facts.name} is from ${formatDate(alert.facts.date)}. Import a newer statement.`, link: '/imports', linkName: 'Import a statement' }
  }
}

/** What the user can choose. The limit goes between "before" and "after". */
export const ruleWords: Record<AlertType, { label: string; before: string; after: string; isAmount?: boolean }> = {
  low_balance: { label: 'Low balance', before: 'My bank accounts will fall below ₹', after: 'in the next 3 months', isAmount: true },
  payment_due: { label: 'Payment due', before: 'A recurring payment is due within', after: 'days' },
  budget: { label: 'Budget', before: 'I have used', after: '% of a budget, and again when I am over it' },
  large_payment: { label: 'Large payment', before: 'One payment is at least ₹', after: 'and is not a known recurring one', isAmount: true },
  price_rise: { label: 'Price rise', before: 'A recurring payment costs more than the last time', after: '' },
  missed_payment: { label: 'Missed payment', before: 'A recurring payment is not in the statement', after: '' },
  goal_behind: { label: 'Goal behind', before: 'I save too little for a goal, or its date has passed', after: '' },
  old_statement: { label: 'Old statement', before: 'The newest payment of a bank account is more than', after: 'days old' },
}
