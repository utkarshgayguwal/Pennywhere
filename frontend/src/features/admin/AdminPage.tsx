import { useDeferredValue, useState } from 'react'
import { Link } from 'react-router'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { momentName } from '../../lib/date'
import { AllUsers } from './AllUsers'
import { AskDialog } from './AskDialog'
import { StatusDialog } from './StatusDialog'
import { useHealth, useUsers, useWithdraw, type Health, type UserSummary } from './data'

export function AdminPage({ me }: { me: number }) {
  const health = useHealth()

  return (
    <>
      <h1 className="text-2xl font-semibold">Admin</h1>
      <p className="mt-1 max-w-prose text-muted">Who uses the app and whether statements can be read. You see one user’s money only after they allow it.</p>
      <div className="mt-6">
        <ErrorMessage error={health.error} />
        {health.isPending && <p className="text-muted">Loading…</p>}
        {health.data && <Overview health={health.data} />}
      </div>
      <AllUsers />
      <Users me={me} />
    </>
  )
}

function Overview({ health: { recent_days, users, imports, banks, failures } }: { health: Health }) {
  const figures = [
    { label: 'Users', value: users.total, note: `${users.new} joined in ${recent_days} days` },
    { label: 'Signed in', value: users.signed_in, note: `in the last ${recent_days} days` },
    { label: 'Statements added', value: imports.confirmed, note: `${imports.waiting_for_review} waiting for review` },
    { label: 'Could not be read', value: imports.failed, note: `in the last ${recent_days} days` },
  ]

  return (
    <>
      {imports.stuck > 0 && (
        <p role="alert" className="mb-6 text-danger">
          {imports.stuck} {imports.stuck === 1 ? 'statement has' : 'statements have'} been waiting to be read for over 5 minutes. Check that the queue worker is running.
        </p>
      )}
      <dl className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        {figures.map((figure) => (
          <div key={figure.label} className="rounded-lg border border-line bg-surface p-4 sm:p-5">
            <dt className="text-sm font-medium text-muted">{figure.label}</dt>
            <dd>
              <span className="mt-2 block text-2xl font-semibold tabular-nums">{figure.value}</span>
              <span className="mt-1 block text-sm text-muted">{figure.note}</span>
            </dd>
          </div>
        ))}
      </dl>

      {banks.length > 0 && (
        <section className="mt-8">
          <h2 className="text-lg font-semibold">Statements by bank, last {recent_days} days</h2>
          <table className="mt-3 w-full max-w-xl text-left text-sm">
            <thead className="text-muted">
              <tr className="border-b border-line">
                <th className="py-2 pr-4 font-medium">Bank</th>
                <th className="py-2 pr-4 text-right font-medium">Added</th>
                <th className="py-2 text-right font-medium">Could not be read</th>
              </tr>
            </thead>
            <tbody>
              {banks.map((bank) => (
                <tr key={bank.name} className="border-b border-line">
                  <td className="py-2 pr-4">{bank.name}</td>
                  <td className="py-2 pr-4 text-right tabular-nums">{bank.confirmed}</td>
                  <td className="py-2 text-right tabular-nums">{bank.failed}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      )}

      {failures.length > 0 && (
        <section className="mt-8">
          <h2 className="text-lg font-semibold">Latest problems</h2>
          <p className="mt-1 text-sm text-muted">Numbers in the reasons are left out, because they can be account numbers.</p>
          <ul className="mt-2 text-sm">
            {failures.map((failure) => (
              <li key={failure.id} className="border-b border-line py-2">
                {failure.reason}
                <span className="block text-muted">
                  {failure.bank}, {momentName(failure.failed_at)}
                </span>
              </li>
            ))}
          </ul>
        </section>
      )}
    </>
  )
}

function Users({ me }: { me: number }) {
  const [asking, setAsking] = useState<UserSummary | null>(null)
  const [changing, setChanging] = useState<UserSummary | null>(null)
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const users = useUsers(useDeferredValue(search.trim()), page)

  return (
    <section className="mt-10">
      <h2 className="text-lg font-semibold">Users</h2>
      <div className="mt-3 max-w-sm">
        <TextField
          label="Search by name or email"
          type="search"
          value={search}
          onChange={(event) => {
            setSearch(event.target.value)
            setPage(1)
          }}
        />
      </div>
      <div className="mt-4">
        <ErrorMessage error={users.error} />
        {users.data?.items.length === 0 && <p>Nobody matches your search.</p>}
        {users.data && users.data.items.length > 0 && (
          <>
            <table className="list-table-wide w-full table-fixed text-left text-sm">
              <thead className="text-muted">
                <tr className="border-b border-line">
                  <th className="py-2 pr-4 font-medium">Name</th>
                  <th className="w-28 py-2 pr-4 font-medium">Joined</th>
                  <th className="w-28 py-2 pr-4 font-medium">Last sign-in</th>
                  <th className="w-24 py-2 pr-4 text-right font-medium">Accounts</th>
                  <th className="w-28 py-2 pr-4 text-right font-medium">Statements</th>
                  <th className="w-28 py-2 pr-4 font-medium">Last one</th>
                  <th className="w-24 py-2 pr-4 text-right font-medium">Problems</th>
                  <th className="w-40 py-2 font-medium">Money</th>
                </tr>
              </thead>
              <tbody>
                {users.data.items.map((user) => (
                  <tr key={user.id} className="border-b border-line align-top">
                    <td data-place="wide" className="py-3 pr-4 break-words">
                      {user.name}
                      {user.is_admin && <span className="text-muted"> (admin)</span>}
                      {user.status === 'suspended' && <span className="text-danger"> (suspended)</span>}
                      <span className="block text-muted">{user.email}</span>
                      {!user.is_admin && (
                        <button
                          type="button"
                          aria-label={user.status === 'active' ? `Suspend ${user.name}` : `Let ${user.name} in again`}
                          className="mt-1 text-muted underline underline-offset-4 hover:text-ink"
                          onClick={() => setChanging(user)}
                        >
                          {user.status === 'active' ? 'Suspend' : 'Let in again'}
                        </button>
                      )}
                    </td>
                    <td data-label="Joined" className="py-3 pr-4">{momentName(user.joined_at)}</td>
                    <td data-label="Last sign-in" className="py-3 pr-4">{user.last_login_at ? momentName(user.last_login_at) : 'Never'}</td>
                    <td data-label="Accounts" className="py-3 pr-4 text-right tabular-nums">{user.accounts_count}</td>
                    <td data-label="Statements" className="py-3 pr-4 text-right tabular-nums">{user.imports_count}</td>
                    <td data-label="Last one" className="py-3 pr-4">{user.last_import_at ? momentName(user.last_import_at) : 'None'}</td>
                    <td data-label="Problems" className="py-3 pr-4 text-right tabular-nums">{user.failures_count}</td>
                    <td data-label="Money" className="py-3">{user.id === me ? <span className="text-muted">You</span> : <Access user={user} onAsk={() => setAsking(user)} />}</td>
                  </tr>
                ))}
              </tbody>
            </table>
            <Pager meta={users.data.meta} onChange={setPage} />
          </>
        )}
      </div>
      {changing && <StatusDialog user={changing} onClose={() => setChanging(null)} />}
      {asking && <AskDialog user={asking} onClose={() => setAsking(null)} />}
    </section>
  )
}

/** What you may see of a user's money, and asking for it. */
function Access({ user, onAsk }: { user: UserSummary; onAsk: () => void }) {
  const withdraw = useWithdraw()
  const active = user.access.filter((grant) => grant.status === 'active')
  const waiting = user.access.find((grant) => grant.status === 'waiting')
  const link = 'text-muted underline underline-offset-4 hover:text-ink'

  return (
    <div className="space-y-1">
      {active.length > 0 && (
        <Link to={`/admin/users/${user.id}`} className="block font-medium text-accent underline underline-offset-4">
          See totals
        </Link>
      )}
      {active.some((grant) => grant.scope === 'transactions') && (
        <Link to={`/admin/users/${user.id}?show=transactions`} className="block font-medium text-accent underline underline-offset-4">
          See transactions
        </Link>
      )}
      {waiting ? (
        <>
          <span className="block text-muted">Asked, no answer yet</span>
          <button type="button" className={link} disabled={withdraw.isPending} onClick={() => withdraw.mutate(waiting.id)}>
            Take back
          </button>
        </>
      ) : (
        user.status === 'active' &&
        !active.some((grant) => grant.scope === 'transactions') && (
          <button type="button" aria-label={`Ask ${user.name} for access`} className={link} onClick={onAsk}>
            {active.length > 0 ? 'Ask for more' : 'Ask for access'}
          </button>
        )
      )}
      <ErrorMessage error={withdraw.error} />
    </div>
  )
}
