import { useState } from 'react'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount } from '../../lib/money'
import { AlertLine } from './AlertLine'
import { useAlerts, useReadAlerts, useSaveAlertRule, type Alert, type AlertRule } from './data'
import { alertText, ruleWords } from './words'

export function AlertsPage() {
  const alerts = useAlerts()
  const read = useReadAlerts()
  const unread = alerts.data?.alerts.filter((alert) => !alert.is_read) ?? []
  const seen = alerts.data?.alerts.filter((alert) => alert.is_read) ?? []

  return (
    <>
      <header className="flex items-start justify-between gap-6">
        <div>
          <h1 className="text-2xl font-semibold">Alerts</h1>
          <p className="mt-1 max-w-prose text-muted">What needs your attention now. An alert goes away by itself when it is no longer true.</p>
        </div>
        {unread.length > 1 && (
          <Button look="secondary" disabled={read.isPending} onClick={() => read.mutate(unread.map((alert) => alert.key))}>
            Mark all as read
          </Button>
        )}
      </header>
      <div className="mt-6 max-w-3xl">
        <ErrorMessage error={alerts.error ?? read.error} />
        {alerts.isPending && <p className="text-muted">Loading…</p>}
        {alerts.data && unread.length === 0 && <p>Nothing new.</p>}
        <ul>
          {unread.map((alert) => (
            <li key={alert.key} className="flex items-start justify-between gap-4 border-b border-line py-4">
              <div className="min-w-0">
                <AlertLine alert={alert} />
              </div>
              <Button look="quiet" className="shrink-0" aria-label={`Mark as read: ${alertText(alert).text}`} disabled={read.isPending} onClick={() => read.mutate([alert.key])}>
                Mark as read
              </Button>
            </li>
          ))}
        </ul>
        {seen.length > 0 && <Seen alerts={seen} />}
        {alerts.data && (
          <section className="mt-10">
            <h2 className="text-lg font-semibold">Tell me when</h2>
            <ul className="mt-2">
              {alerts.data.rules.map((rule) => (
                <Rule key={rule.type} rule={rule} />
              ))}
            </ul>
          </section>
        )}
      </div>
    </>
  )
}

function Seen({ alerts }: { alerts: Alert[] }) {
  return (
    <details className="mt-6">
      <summary className="cursor-pointer text-sm text-muted">
        Read, but still true ({alerts.length})
      </summary>
      <ul>
        {alerts.map((alert) => (
          <li key={alert.key} className="border-b border-line py-3 text-sm">
            <AlertLine alert={alert} />
          </li>
        ))}
      </ul>
    </details>
  )
}

/** "80.00" is shown as "80". */
const shown = (limit: string | null) => limit?.replace(/\.00$/, '') ?? ''

function Rule({ rule }: { rule: AlertRule }) {
  const save = useSaveAlertRule()
  const words = ruleWords[rule.type]
  const [limit, setLimit] = useState(shown(rule.limit))
  const cleaned = cleanAmount(limit)
  const isChanged = rule.limit !== null && cleaned !== shown(rule.limit)
  const error = fieldError(save.error, 'limit')

  return (
    <li className="border-b border-line py-3">
      <form
        className="flex min-h-10 items-center gap-3"
        onSubmit={(event) => {
          event.preventDefault()
          save.mutate({ ...rule, limit: cleaned })
        }}
      >
        <input
          type="checkbox"
          aria-label={words.label}
          className="size-4 shrink-0 accent-accent"
          checked={rule.is_active}
          disabled={save.isPending}
          onChange={(event) => save.mutate({ ...rule, limit: rule.limit === null ? null : shown(rule.limit), is_active: event.target.checked })}
        />
        <span className={`flex flex-wrap items-center gap-2 ${rule.is_active ? '' : 'text-muted'}`}>
          {words.before}
          {rule.limit !== null && (
            <input
              aria-label={`${words.label}: limit`}
              aria-invalid={error ? true : undefined}
              inputMode={words.isAmount ? 'decimal' : 'numeric'}
              autoComplete="off"
              className={`rounded-md border border-control bg-surface px-2 py-1 text-right text-ink tabular-nums aria-invalid:border-danger ${words.isAmount ? 'w-28' : 'w-16'}`}
              value={limit}
              onChange={(event) => setLimit(event.target.value)}
            />
          )}
          {words.after}
        </span>
        {isChanged && (
          <Button type="submit" look="secondary" className="ml-auto" disabled={save.isPending}>
            Save
          </Button>
        )}
      </form>
      <ErrorMessage error={save.error} />
      {error && <p className="mt-1 text-sm text-danger">{error}</p>}
    </li>
  )
}
