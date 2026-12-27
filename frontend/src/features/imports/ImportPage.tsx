import { useEffect, useState, type ReactNode } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { CategoryPicker } from './CategoryPicker'
import { useCategoryChoices } from './choices'
import { useChooseCategory, useConfirmImport, useDiscardImport, useImport, useImportRows, type ImportDetail, type ImportRow } from './data'
import { RememberPrompt } from './RememberPrompt'

export function ImportPage() {
  const { id = '' } = useParams()
  const statement = useImport(id)

  if (statement.isPending) return <p className="text-muted">Loading…</p>
  if (statement.isError) return <ErrorMessage error={statement.error} />

  const { status } = statement.data
  return (
    <>
      <Link to="/imports" className="text-sm text-accent underline underline-offset-4">
        All statements
      </Link>
      <h1 className="mt-3 text-2xl font-semibold">{statement.data.account.nickname}</h1>
      {status === 'processing' && <Reading />}
      {status === 'failed' && (
        <p role="alert" className="mt-4">
          {statement.data.error_message}
        </p>
      )}
      {(status === 'ready' || status === 'confirmed') && <Summary statement={statement.data} />}
      {statement.data.look_alikes > 0 && (
        <p className="mt-5 rounded-md bg-selected p-4">
          {statement.data.look_alikes === 1 ? 'A payment you added by hand looks' : `${statement.data.look_alikes} payments you added by hand look`} like a row of this statement.{' '}
          <Link to="/transactions?by_hand=1" className="font-medium text-accent underline underline-offset-4">
            Check whether it is the same one
          </Link>
          , so that it doesn’t count twice.
        </p>
      )}
      {status !== 'confirmed' && <Actions statement={statement.data} />}
      {(status === 'ready' || status === 'confirmed') && <Rows id={id} editable={status === 'ready'} />}
    </>
  )
}

function Reading() {
  const [isSlow, setIsSlow] = useState(false)
  useEffect(() => {
    const timer = setTimeout(() => setIsSlow(true), 15_000)
    return () => clearTimeout(timer)
  }, [])

  return (
    <div className="mt-4" role="status">
      <p>Reading your statement…</p>
      {isSlow && <p className="mt-2 text-muted">This is taking long. Check that the backend was started with “php artisan dev”, which also runs the background worker.</p>}
    </div>
  )
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div>
      <dt className="text-sm text-muted">{label}</dt>
      <dd className="tabular-nums">{children}</dd>
    </div>
  )
}

function Summary({ statement }: { statement: ImportDetail }) {
  const { period_start, period_end, opening_balance, closing_balance, balance_breaks, gap } = statement
  if (!period_start || !period_end || !opening_balance || !closing_balance) return null

  return (
    <>
      <dl className="mt-5 grid grid-cols-2 gap-x-6 gap-y-4 sm:flex sm:flex-wrap sm:gap-x-10">
        <Fact label="Period">
          {formatDate(period_start)} to {formatDate(period_end)}
        </Fact>
        <Fact label="Opening balance">{formatRupees(opening_balance)}</Fact>
        <Fact label="Closing balance">{formatRupees(closing_balance)}</Fact>
        <Fact label="New rows">{statement.new_rows}</Fact>
        <Fact label="Already imported">{statement.duplicate_rows}</Fact>
      </dl>

      {balance_breaks.length === 0 ? (
        <p className="mt-5">Every balance follows from the one before it, so no row is missing in between.</p>
      ) : (
        <div role="alert" className="mt-5 border-l-4 border-danger pl-4">
          <p className="font-medium text-danger">The balances don’t add up, so a row may be missing. This statement can’t be added.</p>
          <ul className="mt-2 text-sm">
            {balance_breaks.map((item, index) => (
              <li key={index}>
                Page {item.page}, {formatDate(item.date)}: expected {formatRupees(item.expected)}, the bank shows {formatRupees(item.actual)}
              </li>
            ))}
          </ul>
        </div>
      )}
      {gap && (
        <p className="mt-3">
          Your last statement before this one ended with {formatRupees(gap.previous_closing_balance)}. A statement in between may be missing.
        </p>
      )}
      {statement.sets_opening_balance && (
        <p className="mt-3 text-muted">
          This will be your earliest statement, so the account will start with {formatRupees(opening_balance)} on {formatDate(period_start)}.
        </p>
      )}
    </>
  )
}

function Actions({ statement }: { statement: ImportDetail }) {
  const id = String(statement.id)
  const navigate = useNavigate()
  const confirm = useConfirmImport(id)
  const discard = useDiscardImport(id)
  const isBusy = confirm.isPending || discard.isPending

  return (
    <div className="mt-6">
      <div className="flex flex-wrap gap-2">
        {statement.status === 'ready' && (
          <Button disabled={isBusy || statement.balance_breaks.length > 0} onClick={() => confirm.mutate()}>
            {confirm.isPending ? 'Adding…' : 'Add to my ledger'}
          </Button>
        )}
        <Button look="secondary" disabled={isBusy} onClick={() => discard.mutate(undefined, { onSuccess: () => navigate('/imports') })}>
          Discard
        </Button>
      </div>
      <div className="mt-2">
        <ErrorMessage error={confirm.error ?? discard.error} />
      </div>
    </div>
  )
}

const notes: Partial<Record<ImportRow['category_source'], string>> = {
  refund: 'Refund of an earlier payment',
  transfer: 'Transfer between your accounts',
  merchant: 'Category you chose before',
  rule: 'Category found from a keyword',
}

const isRemembered = (row: ImportRow) => row.merchant?.remembered_category_id === row.category.id

function note(row: ImportRow) {
  if (row.category_source === 'user' && row.merchant && isRemembered(row)) return `Remembered for ${row.merchant.name}`
  return notes[row.category_source]
}

function Rows({ id, editable }: { id: string; editable: boolean }) {
  const [page, setPage] = useState(1)
  const rows = useImportRows(id, page, true)
  const choices = useCategoryChoices()
  const choose = useChooseCategory(id, page)
  const [askingFor, setAskingFor] = useState<number | null>(null)

  if (rows.isPending || choices.isPending) return <p className="mt-8 text-muted">Loading rows…</p>
  if (rows.isError || choices.isError) return <ErrorMessage error={rows.error ?? choices.error} />
  if (rows.data.items.length === 0) return <p className="mt-8">There are no new rows in this statement.</p>

  return (
    <section className="mt-8">
      <ErrorMessage error={choose.error} />
      <table className="list-table w-full table-fixed text-left text-sm">
        <thead className="text-muted">
          <tr className="border-b border-line">
            <th className="w-24 py-2 pr-4 font-medium">Date</th>
            <th className="py-2 pr-4 font-medium">Bank’s description</th>
            <th className="w-32 py-2 pr-4 text-right font-medium">Amount</th>
            <th className="w-32 py-2 pr-4 text-right font-medium">Balance</th>
            <th className="w-44 py-2 font-medium xl:w-60">Category</th>
          </tr>
        </thead>
        <tbody>
          {rows.data.items.map((row) => (
            <tr key={row.id} className="border-b border-line align-top">
              <td className="py-3 pr-4 tabular-nums max-md:text-muted">{formatDate(row.date)}</td>
              <td data-place="wide" className="py-3 pr-4 break-words">
                {row.narration}
                <span className="block text-muted">
                  Page {row.page}
                  {note(row) && `. ${note(row)}`}
                </span>
              </td>
              <td data-place="end" className="py-3 pr-4 text-right tabular-nums max-md:font-medium">
                {row.direction === 'in' ? '+' : '−'}
                {formatRupees(row.amount)}
              </td>
              <td data-label="Balance" className="py-3 pr-4 text-right text-muted tabular-nums">{formatRupees(row.balance_after)}</td>
              <td data-place="wide" className="py-2">
                {editable ? (
                  <>
                    <CategoryPicker
                      label={`Category for ${row.narration}`}
                      value={row.category}
                      choices={choices.data}
                      disabled={choose.isPending && choose.variables.rowId === row.id}
                      onChange={(categoryId) => choose.mutate({ rowId: row.id, categoryId }, { onSuccess: () => setAskingFor(row.id) })}
                    />
                    {askingFor === row.id && row.merchant && !isRemembered(row) && (
                      <RememberPrompt
                        category={row.category.name}
                        merchant={row.merchant.name}
                        disabled={choose.isPending}
                        onAlways={() => choose.mutate({ rowId: row.id, categoryId: row.category.id, remember: true })}
                        onOnce={() => setAskingFor(null)}
                      />
                    )}
                  </>
                ) : (
                  <span className="block py-1">{row.category.name}</span>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      <Pager meta={rows.data.meta} onChange={setPage} />
    </section>
  )
}
