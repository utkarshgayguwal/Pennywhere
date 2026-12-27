import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { ErrorMessage } from '../../components/Message'
import { PageHeader } from '../../components/PageHeader'
import { formatRupees } from '../../lib/money'
import { dayName } from '../../lib/period'
import { useChange } from '../settings/data'
import { frequencyNames, kindNames, useRecurring, type Kind, type RecurringItem, type Status } from './data'
import { DueCalendar } from './DueCalendar'
import { RepeatFields } from './RepeatFields'

export function RecurringPage() {
  const recurring = useRecurring()
  const change = useChange('recurring')
  const [editing, setEditing] = useState<RecurringItem | null>(null)
  const items = recurring.data?.items ?? []
  const withStatus = (status: Status) => items.filter((item) => item.status === status)
  const [active, suggested] = [withStatus('active'), withStatus('suggested')]
  const past = [...withStatus('ended'), ...withStatus('dismissed')]
  const setStatus = (item: RecurringItem, status: Status) => change.mutate({ method: 'PATCH', path: `/${item.id}`, body: { status } })

  return (
    <>
      <PageHeader title="Recurring payments" note="What leaves your accounts again and again, such as SIPs, EMIs, recharges and subscriptions.">
        <Button look="secondary" disabled={change.isPending} onClick={() => change.mutate({ method: 'POST', path: '/refresh' })}>
          Look for more
        </Button>
      </PageHeader>

      <div className="mt-6">
        <ErrorMessage error={recurring.error ?? change.error} />
        {recurring.isPending && <p className="text-muted">Loading…</p>}
        {recurring.isSuccess && items.length === 0 && (
          <p className="max-w-prose">
            Nothing found yet. The app looks when you add a statement to your ledger, and needs to see a payment two or three times. If you know that one repeats,
            mark it on the{' '}
            <Link to="/transactions" className="font-medium text-accent underline underline-offset-4">
              Transactions
            </Link>{' '}
            screen.
          </p>
        )}
      </div>

      {suggested.length > 0 && (
        <section className="rounded-lg bg-selected p-4 sm:p-5">
          <h2 className="font-semibold">Do these repeat?</h2>
          <p className="mt-1 text-sm">They count only after you say yes.</p>
          <ul className="mt-3 text-sm">
            {suggested.map((item) => (
              <li key={item.id} className="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t border-line py-3">
                <span className="min-w-0 break-words">
                  <PaymentsLink item={item} /> {formatRupees(item.amount)}, {frequencyNames[item.frequency].toLowerCase()}
                  <span className="block text-muted">
                    Paid {item.payments_count} times, last on {dayName(item.last_date)}
                  </span>
                </span>
                <span className="flex gap-2">
                  <Button disabled={change.isPending} aria-label={`Yes, ${item.merchant.name} repeats`} onClick={() => setStatus(item, 'active')}>
                    Yes
                  </Button>
                  <Button look="secondary" disabled={change.isPending} aria-label={`No, ${item.merchant.name} does not repeat`} onClick={() => setStatus(item, 'dismissed')}>
                    No
                  </Button>
                  <Button look="secondary" aria-label={`Change ${item.merchant.name}`} onClick={() => setEditing(item)}>
                    Change
                  </Button>
                </span>
              </li>
            ))}
          </ul>
        </section>
      )}

      {active.length > 0 && (
        <>
          <p className="mt-8 text-muted">Leaves in an average month</p>
          <p className="text-3xl font-semibold">{formatRupees(recurring.data?.meta.monthly_total ?? '0.00')}</p>
          <p className="mt-1 text-sm text-muted">A yearly payment counts as one twelfth. Investments are included, because that money leaves too.</p>

          <table className="mt-6 list-table w-full table-fixed text-left text-sm">
            <thead className="text-muted">
              <tr className="border-b border-line">
                <th className="py-2 pr-4 font-medium">Paid to</th>
                <th className="w-28 py-2 pr-4 font-medium">How often</th>
                <th className="w-40 py-2 pr-4 xl:w-48 font-medium">Next</th>
                <th className="w-32 py-2 pr-4 xl:w-44 text-right font-medium">Amount</th>
                <th className="w-36 py-2">
                  <span className="sr-only">Actions</span>
                </th>
              </tr>
            </thead>
            {(Object.keys(kindNames) as Kind[]).map((kind) => {
              const group = active.filter((item) => item.kind === kind)
              return (
                group.length > 0 && (
                  <tbody key={kind}>
                    <tr>
                      <th colSpan={5} scope="rowgroup" className="pt-6 pb-2 font-semibold">
                        {kindNames[kind]}
                      </th>
                    </tr>
                    {group.map((item) => (
                      <tr key={item.id} className="border-t border-line align-top">
                        <td className="py-3 pr-4 break-words">
                          <PaymentsLink item={item} />
                        </td>
                        <td data-label="How often" className="py-3 pr-4">{frequencyNames[item.frequency]}</td>
                        <td data-label="Next" className="py-3 pr-4">
                          <span>
                            {dayName(item.next_date)}
                            {item.missed_date && <span className="block text-muted">Not seen on {dayName(item.missed_date)}. Has it stopped?</span>}
                          </span>
                        </td>
                        <td data-place="end" className="py-3 pr-4 text-right tabular-nums">
                          {formatRupees(item.amount)}
                          {item.price_rise && <span className="block text-danger">Up {formatRupees(item.price_rise)}</span>}
                        </td>
                        <td data-place="wide" className="py-2 text-right max-md:-ml-2">
                          <Button look="quiet" aria-label={`Change ${item.merchant.name}`} onClick={() => setEditing(item)}>
                            Change
                          </Button>
                          <Button look="quiet" aria-label={`${item.merchant.name} has stopped`} disabled={change.isPending} onClick={() => setStatus(item, 'ended')}>
                            Stopped
                          </Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                )
              )
            })}
          </table>
          <DueCalendar />
        </>
      )}

      {past.length > 0 && (
        <details className="mt-8 text-sm">
          <summary className="cursor-pointer text-muted">Stopped or not repeating ({past.length})</summary>
          <ul className="mt-2">
            {past.map((item) => (
              <li key={item.id} className="flex flex-wrap items-center justify-between gap-x-4 border-b border-line py-2">
                <span className="min-w-0 break-words">
                  <PaymentsLink item={item} /> {formatRupees(item.amount)}, last on {dayName(item.last_date)}
                </span>
                <Button look="quiet" aria-label={`${item.merchant.name} repeats after all`} disabled={change.isPending} onClick={() => setStatus(item, 'active')}>
                  It repeats
                </Button>
              </li>
            ))}
          </ul>
        </details>
      )}

      {editing && <EditDialog item={editing} onClose={() => setEditing(null)} />}
    </>
  )
}

function PaymentsLink({ item }: { item: RecurringItem }) {
  return (
    <Link to={`/transactions?merchant_id=${item.merchant.id}`} className="font-medium hover:underline" title="See all payments">
      {item.merchant.name}
    </Link>
  )
}

function EditDialog({ item, onClose }: { item: RecurringItem; onClose: () => void }) {
  const change = useChange('recurring')

  return (
    <Dialog title={item.merchant.name} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = Object.fromEntries(new FormData(event.currentTarget))
          change.mutate({ method: 'PATCH', path: `/${item.id}`, body: { ...form, status: 'active' } }, { onSuccess: onClose })
        }}
      >
        <RepeatFields kind={item.kind} frequency={item.frequency} />
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Save
          </Button>
        </div>
      </form>
    </Dialog>
  )
}
