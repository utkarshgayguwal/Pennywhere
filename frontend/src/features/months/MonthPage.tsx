import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { formatDate, momentName } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { dayName, monthName, periodAround } from '../../lib/period'
import { useMonth, useMonthAction, type AccountCheck, type HistoryEntry, type Month } from './data'
import { describe } from './history'

const link = 'font-medium text-accent underline underline-offset-4'
const agrees = (account: AccountCheck) => account.difference === null || account.difference === '0.00'

export function MonthPage() {
  const { month: id = '' } = useParams()
  const month = useMonth(id)

  return (
    <>
      <Link to="/months" className="text-sm text-accent underline underline-offset-4">
        All months
      </Link>
      {month.isPending && <p className="mt-3 text-muted">Loading…</p>}
      {month.isError && (
        <div className="mt-3">
          <ErrorMessage error={month.error} />
        </div>
      )}
      {month.data && <Details key={id} month={month.data} />}
    </>
  )
}

function Details({ month }: { month: Month }) {
  const [isAsking, setIsAsking] = useState(false)
  const name = monthName(month.month)
  const isClosed = month.status === 'closed'
  const allAgree = month.accounts.every(agrees)

  return (
    <>
      <h1 className="mt-3 text-2xl font-semibold">{name}</h1>
      <p className="mt-1 max-w-prose text-muted">
        {isClosed && month.closed_at && `Closed on ${momentName(month.closed_at)}. Nothing in it can change until you reopen it.`}
        {month.status === 'reopened' && 'Open again. Close it when you are done, so that its totals stay the same.'}
        {month.status === 'open' && (month.has_ended ? 'Open.' : 'This month is not over yet, so it can’t be closed.')}
      </p>

      <section className="mt-8">
        <h2 className="text-lg font-semibold">Do your records agree with the bank?</h2>
        <p className="mt-1 text-sm text-muted">Balances at the end of {dayName(periodAround('month', `${month.month}-01`).to)}.</p>
        {month.accounts.length === 0 ? <p className="mt-3">No account had started by then.</p> : <Accounts accounts={month.accounts} />}
      </section>

      {!isClosed && <WorthChecking month={month} />}

      <div className="mt-8 flex flex-wrap items-center gap-4">
        {isClosed ? (
          <Button look="secondary" onClick={() => setIsAsking(true)}>
            Reopen {name}
          </Button>
        ) : (
          <Button disabled={!month.has_ended || !allAgree} onClick={() => setIsAsking(true)}>
            Close {name}
          </Button>
        )}
        {!isClosed && month.has_ended && !allAgree && <p className="text-sm">You can close it once every difference is ₹0.00.</p>}
      </div>

      {month.history.length > 0 && <History entries={month.history} />}
      {isAsking && (isClosed ? <ReopenDialog month={month} onClose={() => setIsAsking(false)} /> : <CloseDialog month={month} onClose={() => setIsAsking(false)} />)}
    </>
  )
}

function Accounts({ accounts }: { accounts: AccountCheck[] }) {
  return (
    <table className="mt-3 list-table w-full table-fixed text-left text-sm">
      <thead className="text-muted">
        <tr className="border-b border-line">
          <th className="py-2 pr-4 font-medium">Account</th>
          <th className="w-40 py-2 pr-4 text-right font-medium">Your records</th>
          <th className="w-40 py-2 pr-4 text-right font-medium">Bank</th>
          <th className="w-40 py-2 text-right font-medium">Difference</th>
        </tr>
      </thead>
      <tbody>
        {accounts.map((account) => (
          <tr key={account.id} className="border-b border-line align-top">
            <td data-place="wide" className="py-3 pr-4 break-words max-md:pb-1!">
              <span className="max-md:font-medium">{account.nickname}</span>
              {account.on_the_way !== '0.00' && (
                <span className="block text-muted">
                  {formatRupees(account.on_the_way)} of a transfer between your accounts reached the bank on another day, so it is not a difference.
                </span>
              )}
              {account.gaps.map((gap) => (
                <span key={gap.after + gap.before} className="block">
                  Rows are missing between {dayName(gap.after)} and {dayName(gap.before)}. In them, {formatRupees(gap.amount.replace('-', ''))} more {gap.amount.startsWith('-') ? 'went out than came in' : 'came in than went out'}.{' '}
                  <Link to="/imports" className={link}>
                    Import that statement
                  </Link>
                </span>
              ))}
              {account.only_in_records.map((entry, index) => (
                <span key={index} className="block">
                  {entry.by_hand ? 'You added a payment' : 'You marked a transfer'} of {formatRupees(entry.amount.replace('-', ''))} on {dayName(entry.date)} that is not in this
                  account’s statements: {entry.description}{' '}
                  {entry.by_hand && (
                    <Link to={`/transactions?${new URLSearchParams({ by_hand: '1', from: entry.date, to: entry.date })}`} className={link}>
                      Look at it
                    </Link>
                  )}
                </span>
              ))}
            </td>
            <td data-label="Your records" className="py-3 pr-4 text-right tabular-nums">{formatRupees(account.ledger_balance)}</td>
            <td data-label="Bank" className="py-3 pr-4 text-right tabular-nums">{account.bank_balance === null ? 'No statement' : formatRupees(account.bank_balance)}</td>
            <td data-label="Difference" className={`py-3 text-right tabular-nums ${agrees(account) ? '' : 'font-medium text-danger'}`}>
              {account.difference === null ? '' : formatRupees(account.difference)}
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}

/** Nothing here stops the user. The app can't know whether an account simply had no more payments. */
function WorthChecking({ month }: { month: Month }) {
  const { from, to } = periodAround('month', `${month.month}-01`)
  const endsEarly = month.accounts.filter((account) => account.last_row_date !== null && account.last_row_date < to)
  if (month.needs_review === 0 && month.waiting_statements === 0 && endsEarly.length === 0) return null

  return (
    <section className="mt-8">
      <h2 className="text-lg font-semibold">Worth checking first</h2>
      <ul className="mt-2 max-w-prose list-disc space-y-2 pl-5 text-sm">
        {month.needs_review > 0 && (
          <li>
            <Link to={`/transactions?${new URLSearchParams({ needs_review: '1', from, to })}`} className={link}>
              {month.needs_review} {month.needs_review === 1 ? 'transaction has' : 'transactions have'} no category
            </Link>
            . After closing, you would have to reopen the month to change that.
          </li>
        )}
        {month.waiting_statements > 0 && (
          <li>
            <Link to="/imports" className={link}>
              A statement with rows of this month
            </Link>{' '}
            is still waiting for you to add it to your ledger.
          </li>
        )}
        {endsEarly.map((account) => (
          <li key={account.id}>
            The newest row of {account.nickname} is from {dayName(account.last_row_date ?? '')}. If there were payments after that, import them first.
          </li>
        ))}
      </ul>
    </section>
  )
}

function CloseDialog({ month, onClose }: { month: Month; onClose: () => void }) {
  const change = useMonthAction(month.month)

  return (
    <Dialog title={`Close ${monthName(month.month)}?`} onClose={onClose}>
      <p className="text-sm">Its categories and amounts can’t change until you reopen it, and statements with new rows for it are refused.</p>
      <div className="mt-5 space-y-4">
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button disabled={change.isPending} onClick={() => change.mutate({ action: 'close' }, { onSuccess: onClose })}>
            Close month
          </Button>
        </div>
      </div>
    </Dialog>
  )
}

function ReopenDialog({ month, onClose }: { month: Month; onClose: () => void }) {
  const change = useMonthAction(month.month)

  return (
    <Dialog title={`Reopen ${monthName(month.month)}?`} onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const reason = String(new FormData(event.currentTarget).get('reason'))
          change.mutate({ action: 'reopen', reason }, { onSuccess: onClose })
        }}
      >
        <TextField
          label="Why?"
          name="reason"
          required
          maxLength={300}
          hint="Kept with the month, together with everything you change after this."
          error={fieldError(change.error, 'reason')}
        />
        <ErrorMessage error={change.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={change.isPending}>
            Reopen month
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function History({ entries }: { entries: HistoryEntry[] }) {
  return (
    <section className="mt-10">
      <h2 className="text-lg font-semibold">What happened since it was first closed</h2>
      <ul className="mt-2 text-sm">
        {entries.map((entry) => (
          <li key={entry.id} className="border-b border-line py-2 break-words">
            {describe(entry)}
            {entry.transaction && (
              <span className="block">
                {formatDate(entry.transaction.date)}, {entry.transaction.direction === 'out' ? '−' : '+'}
                {formatRupees(entry.transaction.amount)}, {entry.transaction.narration}
              </span>
            )}
            <span className="block text-muted">{momentName(entry.created_at)}</span>
          </li>
        ))}
      </ul>
    </section>
  )
}
