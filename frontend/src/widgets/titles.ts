import type { WidgetSize, WidgetType } from '../features/dashboard/data'

export const widgetTitles: Record<WidgetType, string> = {
  spent: 'Spent',
  earned: 'Earned',
  invested: 'Invested',
  months: 'Income and spending by month',
  categories: 'Spending by category',
  needs_review: 'Needs review',
}

export const widgetWidths: Record<WidgetSize, string> = { small: 'col-span-2', medium: 'col-span-3', large: 'col-span-6' }
