import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { useNetWorth, type Holding, type NetWorth } from './data'
import { NetWorthChart } from './NetWorthChart'
import { ValueDialog } from './ValueDialog'

export function NetWorthPage() {
  const netWorth = useNetWorth()
  const [editing, setEditing] = useState<number | 'new' | null>(null)

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Net worth</h1>
          <p className="mt-1 max-w-prose text-muted">Everything you own, less everything you owe.</p>
        </div>
        <Button disabled={!netWorth.data} onClick={() => setEditing('new')}>
          Add a value
        </Button>
      </header>
      <div className="mt-6">
        <ErrorMessage error={netWorth.error} />
        {netWorth.isPending && <p className="text-muted">Loading…</p>}
        {netWorth.data?.months.length === 0 && (
          <p>
            There is nothing to add up yet. Import a{' '}
            <Link to="/imports" className="font-medium text-accent underline underline-offset-4">
              bank statement
            </Link>
            , or use “Add a value” for something you own or owe.
          </p>
        )}
        {netWorth.data && netWorth.data.months.length > 0 && <Overview data={netWorth.data} onEdit={setEditing} />}
      </div>
      {editing !== null && netWorth.data && (
        <ValueDialog accounts={netWorth.data.accounts} accountId={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />
      )}
    </>
  )
}

function Overview({ data, onEdit }: { data: NetWorth; onEdit: (id: number) => void }) {
  // The rest are starter accounts that were never used. "Add a value" offers them.
  const used = data.accounts.filter((account) => account.is_bank || account.needs_value || account.values.length > 0 || account.amount !== '0.00')

  return (
    <>
      <p className="text-3xl font-semibold tabular-nums">{formatRupees(data.net_worth)}</p>
      {data.change && <p className="mt-1 text-sm text-muted">{changeText(data.change)}</p>}
      <NetWorthChart months={data.months} />
      <div className="mt-10 grid grid-cols-2 items-start gap-10">
        <Holdings title="You own" total={data.owned} accounts={used.filter((account) => account.type === 'asset')} empty="Nothing yet." onEdit={onEdit} />
        <Holdings title="You owe" total={data.owed} accounts={used.filter((account) => account.type === 'liability')} empty="No loans or card bills are known." onEdit={onEdit} />
      </div>
    </>
  )
}

function changeText({ since, amount }: { since: string; amount: string }): string {
  if (amount === '0.00') return `The same as on ${formatDate(since)}.`
  return `${formatRupees(amount.replace('-', ''))} ${amount.startsWith('-') ? 'less' : 'more'} than on ${formatDate(since)}.`
}

type HoldingsProps = { title: string; total: string; accounts: Holding[]; empty: string; onEdit: (id: number) => void }

function Holdings({ title, total, accounts, empty, onEdit }: HoldingsProps) {
  return (
    <section>
      <h2 className="flex justify-between gap-4 border-b border-control pb-2 text-lg font-semibold">
        {title}
        <span className="tabular-nums">{formatRupees(total)}</span>
      </h2>
      {accounts.length === 0 && <p className="mt-3 text-sm text-muted">{empty}</p>}
      <ul className="text-sm">
        {accounts.map((account) => (
          <li key={account.id} className="border-b border-line py-3">
            <div className="flex items-baseline justify-between gap-4">
              <Link to={`/ledger/${account.id}`} className="min-w-0 font-medium break-words hover:underline" title="See its entries">
                {account.name.replace(/^.* > /, '')}
              </Link>
              <span className="tabular-nums">{account.needs_value ? 'Not known' : formatRupees(account.amount)}</span>
            </div>
            <div className="mt-1 flex items-start justify-between gap-4 text-muted">
              <span className={`min-w-0 ${account.needs_value ? 'text-ink' : ''}`}>{noteOf(account)}</span>
              {!account.is_bank && !account.is_person && (
                <Button look="quiet" className="-my-1 shrink-0" aria-label={`Set the value of ${account.name}`} onClick={() => onEdit(account.id)}>
                  {account.values.length > 0 ? 'Update' : 'Set value'}
                </Button>
              )}
            </div>
          </li>
        ))}
      </ul>
    </section>
  )
}

function noteOf(account: Holding): string {
  if (account.is_bank) return 'From its statements'
  if (account.is_person) return account.type === 'liability' ? 'You owe them' : 'They owe you'
  if (account.needs_value && account.type === 'liability') return 'Only your payments are known. Enter what you still owe; until then it counts as ₹0.00.'
  if (account.needs_value) return 'More was taken out than went in. Enter what is left; until then it counts as ₹0.00.'
  if (account.values.length > 0) return `Your value of ${formatDate(account.values[0].valued_on)}, with the payments since then`
  return account.type === 'liability' ? 'Added up from its entries' : 'What you put in, less what you took out'
}
