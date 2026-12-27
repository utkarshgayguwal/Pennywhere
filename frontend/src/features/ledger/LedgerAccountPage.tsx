import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { PeriodBar } from '../../components/PeriodBar'
import { usePeriod } from '../../components/usePeriod'
import type { Page } from '../../lib/api'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { formatBalance, useLedgerAccount, type AccountSummary, type LedgerEntry } from './data'

const amount = (text: string) => (text === '0.00' ? '' : formatRupees(text))

export function LedgerAccountPage() {
  const { id = '' } = useParams()
  const { range, period, show, changeRange, step } = usePeriod('month')
  // A page number belongs to one account and period, and starts again when either changes.
  const list = `${id} ${period.from} ${period.to}`
  const [place, setPlace] = useState({ list, page: 1 })
  const ledger = useLedgerAccount(id, period, place.list === list ? place.page : 1)
  const query = new URLSearchParams({ range, ...period }).toString()

  return (
    <>
      <Link to={`/ledger?${query}`} className="text-sm text-accent underline underline-offset-4">
        Trial balance
      </Link>
      <h1 className="mt-3 text-2xl font-semibold break-words">{ledger.data?.meta.account.name ?? 'Account'}</h1>
      <div className="mt-6">
        <PeriodBar range={range} period={period} onRange={changeRange} onStep={step} onDates={(next) => show('custom', next)} />
      </div>
      <div className="mt-6">
        <ErrorMessage error={ledger.error} />
        {ledger.isPending && <p className="text-muted">Loading…</p>}
        {ledger.data && (
          <>
            <Entries data={ledger.data} query={query} />
            <Pager meta={ledger.data.meta} onChange={(page) => setPlace({ list, page })} />
          </>
        )}
      </div>
    </>
  )
}

function Entries({ data: { items, meta }, query }: { data: Page<LedgerEntry, AccountSummary>; query: string }) {
  return (
    <table className="list-table w-full table-fixed text-left text-sm">
      <thead className="text-muted">
        <tr className="border-b border-line">
          <th className="w-28 py-2 pr-4 font-medium">Date</th>
          <th className="py-2 pr-4 font-medium">Entry</th>
          <th className="w-28 py-2 pr-4 xl:w-32 text-right font-medium">Debit</th>
          <th className="w-28 py-2 pr-4 xl:w-32 text-right font-medium">Credit</th>
          <th className="w-36 py-2 text-right xl:w-40 font-medium">Balance</th>
        </tr>
      </thead>
      <tbody>
        {meta.current_page === 1 && (
          <tr className="border-b border-line font-medium">
            <td />
            <td data-place="wide" className="py-3 pr-4">Balance before this period</td>
            <td />
            <td />
            <td data-label="Balance" className="py-3 text-right tabular-nums">{formatBalance(meta.opening)}</td>
          </tr>
        )}
        {items.map((entry) => (
          <tr key={entry.id} className="border-b border-line align-top">
            <td data-place="wide" className="py-3 pr-4 tabular-nums max-md:text-muted">{formatDate(entry.date)}</td>
            <td data-place="wide" className="py-3 pr-4 break-words">
              {entry.debit === '0.00' ? 'To ' : 'From '}
              {entry.other_accounts.map((account, index) => (
                <span key={account.id}>
                  {index > 0 && ', '}
                  <Link to={`/ledger/${account.id}?${query}`} className="font-medium hover:underline">
                    {account.name}
                  </Link>
                </span>
              ))}
              <span className="block">{entry.description}</span>
              {entry.statements.map((statement) => (
                <Link key={statement.import_id} to={`/imports/${statement.import_id}`} className="mr-3 text-muted underline underline-offset-4">
                  {statement.account} statement, page {statement.page}
                </Link>
              ))}
            </td>
            <td data-label="Debit" className="py-3 pr-4 text-right tabular-nums">{amount(entry.debit)}</td>
            <td data-label="Credit" className="py-3 pr-4 text-right tabular-nums">{amount(entry.credit)}</td>
            <td data-label="Balance" className="py-3 text-right tabular-nums">{formatBalance(entry.balance)}</td>
          </tr>
        ))}
        {items.length === 0 && (
          <tr className="border-b border-line">
            <td />
            <td colSpan={4} data-place="wide" className="py-3 text-muted">
              No entries in this period.
            </td>
          </tr>
        )}
      </tbody>
      {meta.current_page === meta.last_page && (
        <tfoot>
          <tr className="font-semibold">
            <td />
            <th scope="row" data-place="wide" className="py-3 pr-4 font-semibold">
              Total of this period, and balance at its end
            </th>
            <td data-label="Debit" className="py-3 pr-4 text-right tabular-nums">{formatRupees(meta.debit)}</td>
            <td data-label="Credit" className="py-3 pr-4 text-right tabular-nums">{formatRupees(meta.credit)}</td>
            <td data-label="Balance" className="py-3 text-right tabular-nums">{formatBalance(meta.closing)}</td>
          </tr>
        </tfoot>
      )}
    </table>
  )
}
