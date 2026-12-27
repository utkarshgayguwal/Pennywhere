import type { WidgetSize, WidgetType } from '../features/dashboard/data'

export const widgetTitles: Record<WidgetType, string> = {
  spent: 'Spent',
  earned: 'Earned',
  invested: 'Invested',
  ask: 'Ask a question',
  free_to_spend: 'Free to spend',
  fixed_outflow: 'Fixed monthly outflow',
  budgets: 'Budgets',
  goals: 'Goals',
  loans: 'Loans',
  forecast: 'Forecast',
  alerts: 'Alerts',
  money_story: 'Money story',
  months: 'Income and spending by month',
  categories: 'Spending by category',
  needs_review: 'Needs review',
}

export const widgetWidths: Record<WidgetSize, string> = { small: 'col-span-2', medium: 'col-span-3', large: 'col-span-6' }
