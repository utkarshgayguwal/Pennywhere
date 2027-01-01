import { useState } from 'react'
import { Button } from '../../components/Button'
import { Dialog } from '../../components/Dialog'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { momentName, momentTime } from '../../lib/date'
import { claudeCodeCommand, claudeCodeSettings, useAiConnections, useConnectAi, useDisconnectAi, type AiConnection, type NewConnection } from './data'

export function AiAppsPage() {
  const connections = useAiConnections()
  const [isConnecting, setIsConnecting] = useState(false)
  const [made, setMade] = useState<NewConnection | null>(null)
  const [removing, setRemoving] = useState<AiConnection | null>(null)

  return (
    <>
      <h1 className="text-2xl font-semibold">AI apps</h1>
      <p className="mt-1 max-w-prose text-muted">Ask an AI app of your own about your money, such as “how much more did I spend on food than last month?”. Pennywhere itself contains no AI.</p>
      <div className="mt-6 max-w-3xl">
        <dl className="grid gap-x-8 gap-y-4 rounded-lg border border-line bg-surface p-4 text-sm sm:grid-cols-2">
          <div>
            <dt className="font-medium">It can read</dt>
            <dd className="mt-1 text-muted">Totals for a period, categories, budgets, tags and recurring payments, your net worth, goals, loans and forecast, and how complete your records are. This includes the names you gave to categories, goals, loans and tags</dd>
          </div>
          <div>
            <dt className="font-medium">It never gets</dt>
            <dd className="mt-1 text-muted">Single payments, shops, people, account numbers or UPI IDs. It can’t change anything</dd>
          </div>
        </dl>
        <p className="mt-4 max-w-prose text-sm">What it reads goes to the company behind the AI, unless the AI runs on your own computer. Pennywhere can’t control what happens to it there.</p>
        <Button className="mt-6" onClick={() => setIsConnecting(true)}>
          Connect an AI app
        </Button>
        <div className="mt-6">
          <ErrorMessage error={connections.error} />
          {connections.isPending && <p className="text-muted">Loading…</p>}
          {connections.data?.length === 0 && <p>No AI app is connected.</p>}
          <ul>
            {connections.data?.map((connection) => (
              <li key={connection.id} className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-line py-4">
                <div className="min-w-0">
                  <p className="font-medium break-words">{connection.name}</p>
                  <p className="text-sm text-muted">
                    {new Date(connection.expires_at) < new Date() ? 'Ended' : 'Works until'} {momentName(connection.expires_at)}. {connection.last_used_at ? `Last used on ${momentTime(connection.last_used_at)}.` : 'Not used yet.'}
                  </p>
                </div>
                <Button look="danger" className="max-sm:-ml-2" aria-label={`Disconnect ${connection.name}`} onClick={() => setRemoving(connection)}>
                  Disconnect
                </Button>
              </li>
            ))}
          </ul>
        </div>
      </div>
      {isConnecting && (
        <ConnectDialog
          onClose={() => setIsConnecting(false)}
          onMade={(connection) => {
            setIsConnecting(false)
            setMade(connection)
          }}
        />
      )}
      {made && <TokenDialog made={made} onClose={() => setMade(null)} />}
      {removing && <DisconnectDialog connection={removing} onClose={() => setRemoving(null)} />}
    </>
  )
}

function ConnectDialog({ onClose, onMade }: { onClose: () => void; onMade: (made: NewConnection) => void }) {
  const connect = useConnectAi()

  return (
    <Dialog title="Connect an AI app" onClose={onClose}>
      <form
        className="space-y-5"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          connect.mutate({ name: String(form.get('name')), password: String(form.get('password')) }, { onSuccess: onMade })
        }}
      >
        <TextField label="Name" name="name" required maxLength={60} autoComplete="off" defaultValue="Claude Code" hint="So that you know later which one it is." error={fieldError(connect.error, 'name')} />
        <TextField
          label="Your password"
          name="password"
          type="password"
          required
          autoComplete="current-password"
          hint="So that nobody else can connect one on your unlocked device."
          error={fieldError(connect.error, 'password')}
        />
        <ErrorMessage error={connect.error} />
        <div className="flex justify-end gap-2">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" disabled={connect.isPending}>
            Create token
          </Button>
        </div>
      </form>
    </Dialog>
  )
}

function TokenDialog({ made, onClose }: { made: NewConnection; onClose: () => void }) {
  return (
    <Dialog title="Copy this now" onClose={onClose}>
      <p className="text-sm">The token is shown only once. Whoever has it can read your totals until {momentName(made.connection.expires_at)}, so keep it to yourself.</p>
      <div className="mt-5 space-y-5">
        <Copyable label="Settings for Claude Code" text={claudeCodeSettings(made)} note="Save it as pennywhere.json in a new, empty folder." />
        <Copyable label="Command to start it" text={claudeCodeCommand} note="Run it in that folder, each time. It also stops Claude Code from running commands and reading your files." />
        <Copyable label="Address, for another app" text={made.url} />
        <Copyable label="Token, for another app" text={made.token} />
      </div>
      <div className="mt-6 flex justify-end">
        <Button onClick={onClose}>Done</Button>
      </div>
    </Dialog>
  )
}

function Copyable({ label, text, note }: { label: string; text: string; note?: string }) {
  const [state, setState] = useState<'idle' | 'copied' | 'failed'>('idle')

  return (
    <section aria-label={label}>
      <div className="flex items-center justify-between gap-3">
        <h3 className="text-sm font-medium">{label}</h3>
        <Button
          look="quiet"
          aria-label={`Copy: ${label}`}
          onClick={async () => {
            // Browsers allow it only on https and localhost.
            const copied = await navigator.clipboard?.writeText(text).then(
              () => true,
              () => false,
            )
            setState(copied ? 'copied' : 'failed')
          }}
        >
          <span role="status">{{ idle: 'Copy', copied: 'Copied', failed: 'Select it and copy' }[state]}</span>
        </Button>
      </div>
      <pre className="mt-1 max-h-40 overflow-auto rounded-md border border-line bg-page p-3 text-xs break-all whitespace-pre-wrap select-all">{text}</pre>
      {note && <p className="mt-1 text-sm text-muted">{note}</p>}
    </section>
  )
}

function DisconnectDialog({ connection, onClose }: { connection: AiConnection; onClose: () => void }) {
  const disconnect = useDisconnectAi()

  return (
    <Dialog title="Disconnect this app?" onClose={onClose}>
      <p className="text-sm break-words">“{connection.name}” can’t read anything new from now on. What it has already read stays with it.</p>
      <ErrorMessage error={disconnect.error} />
      <div className="mt-5 flex justify-end gap-2">
        <Button look="secondary" onClick={onClose}>
          Cancel
        </Button>
        <Button disabled={disconnect.isPending} onClick={() => disconnect.mutate(connection.id, { onSuccess: onClose })}>
          Disconnect
        </Button>
      </div>
    </Dialog>
  )
}
