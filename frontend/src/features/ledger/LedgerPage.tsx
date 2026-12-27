import { Link } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { PeriodBar } from '../../components/PeriodBar'
import { usePeriod } from '../../components/usePeriod'
import { formatRupees } from '../../lib/money'
import { dayName } from '../../lib/period'
import { typeNames, useTrialBalance, type AccountType, type TrialBalance } from './data'

export function LedgerPage() {
  const { range, period, show, changeRange, step } = usePeriod('month')
  const balances = useTrialBalance(period.to)
  // The entries of an account open for the same period.
  const query = new URLSearchParams({ range, ...period })

  return (
    <>
      <h1 className="text-2xl font-semibold">Ledger</h1>
      <p className="mt-1 max-w-prose text-muted">
        The same records as an accountant reads them. Every entry has two sides: debit (Dr) is where money went, credit (Cr) is where it came from.
      </p>
      <div className="mt-6">
        <PeriodBar range={range} period={period} onRange={changeRange} onStep={step} onDates={(next) => show('custom', next)} />
      </div>
      <section className="mt-8">
        <h2 className="text-lg font-semibold">Trial balance</h2>
        <p className="mt-1 max-w-prose text-sm text-muted">
          Balances at the end of {dayName(period.to)}, counted from the day your records start. Choose an account to see its entries in this period.
        </p>
        <ErrorMessage error={balances.error} />
        {balances.isPending && <p className="mt-3 text-muted">Loading…</p>}
        {balances.data?.accounts.length === 0 && <p className="mt-3">There are no entries up to this day.</p>}
        {balances.data && balances.data.accounts.length > 0 && <Table data={balances.data} query={query.toString()} />}
      </section>
    </>
  )
}

function Table({ data, query }: { data: TrialBalance; query: string }) {
  const agrees = data.total_debit === data.total_credit

  return (
    <>
      <table className="list-table mt-3 w-full max-w-4xl table-fixed text-left text-sm">
        <thead className="text-muted">
          <tr className="border-b border-line">
            <th className="w-20 py-2 pr-4 font-medium">Code</th>
            <th className="py-2 pr-4 font-medium">Account</th>
            <th className="w-40 py-2 pr-4 text-right font-medium">Debit</th>
            <th className="w-40 py-2 text-right font-medium">Credit</th>
          </tr>
        </thead>
        {(Object.keys(typeNames) as AccountType[]).map((type) => {
          const accounts = data.accounts.filter((account) => account.type === type)
          return (
            accounts.length > 0 && (
              <tbody key={type}>
                <tr>
                  <th colSpan={4} scope="rowgroup" className="pt-6 pb-2 font-semibold">
                    {typeNames[type].name} <span className="font-normal text-muted">({typeNames[type].meaning})</span>
                  </th>
                </tr>
                {accounts.map((account) => (
                  <tr key={account.id} className="border-t border-line">
                    <td className="py-2 pr-4 text-muted tabular-nums max-md:hidden">{account.code}</td>
                    <td data-place="wide" className="py-2 pr-4 break-words">
                      <Link to={`/ledger/${account.id}?${query}`} className="font-medium hover:underline">
                        {account.name}
                      </Link>
                    </td>
                    <td data-label="Debit" className="py-2 pr-4 text-right tabular-nums">{account.debit && formatRupees(account.debit)}</td>
                    <td data-label="Credit" className="py-2 text-right tabular-nums">{account.credit && formatRupees(account.credit)}</td>
                  </tr>
                ))}
              </tbody>
            )
          )
        })}
        <tfoot>
          <tr className="border-t-2 border-control font-semibold">
            <td />
            <th scope="row" data-place="wide" className="py-3 pr-4 font-semibold">
              Total
            </th>
            <td data-label="Debit" className="py-3 pr-4 text-right tabular-nums">{formatRupees(data.total_debit)}</td>
            <td data-label="Credit" className="py-3 text-right tabular-nums">{formatRupees(data.total_credit)}</td>
          </tr>
        </tfoot>
      </table>
      <p className={`mt-3 text-sm ${agrees ? '' : 'text-danger'}`}>
        {agrees ? 'Both sides add up to the same total, so no entry is missing a side. This can’t show whether a category is right.' : 'The two sides differ, so an entry is damaged. Please report this.'}
      </p>
    </>
  )
}
