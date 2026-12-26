import { formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import type { Goal } from './data'

export const statusNames: Record<Goal['status'], string | null> = {
  reached: 'Reached',
  late: 'Date has passed',
  on_track: 'On track',
  behind: 'Behind',
  open: null,
}

/** What is needed, what really happens, and where that leads. */
export function paceText(goal: Goal): string {
  if (goal.status === 'reached') return 'You have the full amount.'

  const usual = goal.usual_per_month
  const parts = []
  if (goal.needed_per_month) parts.push(`Save ${formatRupees(goal.needed_per_month)} a month to get there in time.`)
  if (usual === null) parts.push('Your usual saving shows once there is a month to look back on.')
  else if (usual === '0.00') parts.push('Lately nothing was added.')
  else if (usual.startsWith('-')) parts.push(`Lately it went down by ${formatRupees(usual.slice(1))} a month.`)
  else parts.push(`Lately you added ${formatRupees(usual)} a month.`)
  if (goal.expected_month) parts.push(`At that pace you get there in ${monthName(goal.expected_month)}.`)

  return parts.join(' ')
}
