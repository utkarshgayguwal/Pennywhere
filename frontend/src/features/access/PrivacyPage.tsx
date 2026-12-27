import { useState } from 'react'
import { Button } from '../../components/Button'
import { SelectField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { Pager } from '../../components/Pager'
import { momentName, momentTime } from '../../lib/date'
import { periodName } from '../../lib/period'
import { scopeNames, useAnswer, useGrants, type Grant, type Scope } from './data'

export function PrivacyPage() {
  const [page, setPage] = useState(1)
  const grants = useGrants(page)

  return (
    <>
      <h1 className="text-2xl font-semibold">Privacy</h1>
      <p className="mt-1 max-w-prose text-muted">Nobody but you sees your amounts, unless you allow it here.</p>

      <section className="mt-6">
        <h2 className="text-lg font-semibold">Requests to see your money</h2>
        <div className="mt-3 max-w-3xl">
          <ErrorMessage error={grants.error} />
          {grants.isPending && <p className="text-muted">Loading…</p>}
          {grants.data?.items.length === 0 && <p>Nobody has asked. An admin who wants to help you with something has to ask first, and you decide.</p>}
          <ul>
            {grants.data?.items.map((grant) => (
              <Row key={grant.id} grant={grant} />
            ))}
          </ul>
          {grants.data && <Pager meta={grants.data.meta} onChange={setPage} />}
        </div>
      </section>

      <section className="mt-10 max-w-prose">
        <h2 className="text-lg font-semibold">What an admin always sees</h2>
        <p className="mt-2">
          Your name, email, the days you joined and last signed in, how many accounts and statements you have, and why a statement could not be read, without any numbers.
        </p>
        <p className="mt-2">Spending of all users together, by month and category. An amount appears there only when at least 10 people are in it.</p>
      </section>
    </>
  )
}

function Row({ grant }: { grant: Grant }) {
  const answer = useAnswer()
  const who = grant.admin?.name ?? 'An admin who has left'

  return (
    <li className="border-b border-line py-5">
      <p className="font-medium break-words">
        {grant.status === 'waiting' && `${who} asks to see ${grant.sees_totals_until ? 'your transactions too' : scopeNames[grant.scope]}`}
        {grant.status === 'active' && `${who} can see ${scopeNames[grant.scope]} until ${momentTime(grant.expires_at ?? '')}`}
        {grant.status === 'declined' && `You declined ${who} on ${momentName(grant.declined_at ?? '')}`}
        {grant.status === 'stopped' && `You stopped the access of ${who} on ${momentTime(grant.stopped_at ?? '')}`}
        {grant.status === 'expired' && `${who} could see ${scopeNames[grant.scope]} until ${momentTime(grant.expires_at ?? '')}`}
      </p>
      <p className="mt-1 text-sm break-words text-muted">
        {grant.admin && `${grant.admin.email}. `}Asked on {momentName(grant.asked_at)}
      </p>
      <p className="mt-1 text-sm break-words">Reason: {grant.reason}</p>
      {grant.status === 'waiting' && <AnswerForm grant={grant} answer={answer} />}
      {grant.status === 'active' && (
        <Button look="secondary" className="mt-3" disabled={answer.isPending} onClick={() => answer.mutate({ id: grant.id, action: 'stop' })}>
          Stop access
        </Button>
      )}
      {grant.granted_at && <Views grant={grant} />}
      <ErrorMessage error={answer.error} />
    </li>
  )
}

const leftOut = 'People are shown as “Person”, and the bank’s text, UPI IDs, account numbers, tags and what you typed yourself are left out.'

const choices: { scope: Scope; label: string; note: string }[] = [
  { scope: 'totals', label: 'Only my totals', note: 'What you earned, spent and invested each month, and your spending by category, with the names of your categories.' },
  {
    scope: 'transactions',
    label: 'My totals and transactions',
    note: `Also each payment: its date, amount, category and shop. ${leftOut}`,
  },
]

function AnswerForm({ grant, answer }: { grant: Grant; answer: ReturnType<typeof useAnswer> }) {
  const [chosen, setScope] = useState<Scope>('totals')
  const already = grant.sees_totals_until
  const scope = already ? 'transactions' : chosen
  // Never more than what was asked for.
  const offered = grant.scope === 'totals' ? choices.slice(0, 1) : choices

  return (
    <form
      className="mt-4 space-y-4 rounded-md bg-selected p-4 text-sm"
      onSubmit={(event) => {
        event.preventDefault()
        answer.mutate({ id: grant.id, action: 'allow', scope, days: Number(new FormData(event.currentTarget).get('days')) })
      }}
    >
      {already ? (
        <>
          <p>They can already see your totals until {momentTime(already)}. That stays the same, whatever you answer here.</p>
          <p>
            <span className="font-medium">If you allow this, they also see each payment:</span> its date, amount, category and shop. {leftOut}
          </p>
        </>
      ) : (
        <fieldset>
          <legend className="font-medium">What do you want to show?</legend>
          {offered.map((choice) => (
            <label key={choice.scope} className="mt-2 flex items-start gap-3">
              <input type="radio" name="scope" className="mt-0.5 size-4 shrink-0 accent-accent" checked={scope === choice.scope} onChange={() => setScope(choice.scope)} />
              <span>
                {choice.label}
                <span className="block text-muted">{choice.note}</span>
              </span>
            </label>
          ))}
        </fieldset>
      )}
      <div className="flex flex-wrap items-end gap-3">
        <div className="w-full sm:w-40">
          <SelectField label="For how long?" name="days" defaultValue="1">
            <option value="1">1 day</option>
            <option value="7">7 days</option>
            <option value="30">30 days</option>
          </SelectField>
        </div>
        <Button type="submit" disabled={answer.isPending}>
          Allow
        </Button>
        <Button look="secondary" disabled={answer.isPending} onClick={() => answer.mutate({ id: grant.id, action: 'decline' })}>
          Decline
        </Button>
      </div>
      <p className="text-muted">You can stop it at any time, and you see here each time they look.</p>
    </form>
  )
}

function Views({ grant: { views, views_count } }: { grant: Grant }) {
  if (views_count === 0) return <p className="mt-3 text-sm text-muted">They have not looked yet.</p>

  return (
    <details className="mt-3 text-sm">
      <summary className="cursor-pointer text-muted hover:text-ink">
        They looked {views_count} {views_count === 1 ? 'time' : 'times'}, last on {momentTime(views[0].seen_at)}
      </summary>
      <ul className="mt-2">
        {views.map((view) => (
          <li key={view.id} className="flex gap-3 py-1">
            <span className="w-36 shrink-0 tabular-nums">{momentTime(view.seen_at)}</span>
            <span>
              {view.scope === 'totals' ? 'Totals' : 'Transactions'} of {periodName(view)}
              {(view.page ?? 1) > 1 && `, page ${view.page}`}
            </span>
          </li>
        ))}
      </ul>
      {views_count > views.length && <p className="mt-1 text-muted">These are the latest {views.length}.</p>}
    </details>
  )
}
