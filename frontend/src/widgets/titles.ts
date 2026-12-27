import type { WidgetSize, WidgetType } from '../features/dashboard/data'

export const widgetTitles: Record<WidgetType, string> = {
  spent: 'Spent',
  earned: 'Earned',
  invested: 'Invested',
  free_to_spend: 'Free to spend',
  fixed_outflow: 'Fixed monthly outflow',
  budgets: 'Budgets',
  goals: 'Goals',
  net_worth: 'Net worth',
  loans: 'Loans',
  people: 'Who owes what',
  forecast: 'Forecast',
  alerts: 'Alerts',
  money_story: 'Money story',
  months: 'Income and spending by month',
  categories: 'Spending by category',
  needs_review: 'Needs review',
}

export const widgetWidths: Record<WidgetSize, string> = { small: 'col-span-2', medium: 'col-span-3', large: 'col-span-6' }
