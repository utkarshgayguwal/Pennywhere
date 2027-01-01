import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { api } from '../../lib/api'

/** Asks for it without blocking anything, because the app also has to work before a mail service is set up. */
export function ConfirmEmailNotice({ email }: { email: string }) {
  const [isHidden, setIsHidden] = useState(false)
  const send = useMutation({ mutationFn: () => api<null>('POST', '/email/link') })

  if (isHidden) return null

  return (
    <section aria-label="Confirm your email" className="mb-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-3 rounded-lg border border-line bg-surface px-4 py-3">
      <div className="min-w-0 flex-1 basis-64 text-sm">
        {send.isSuccess ? (
          <p role="status">
            A link is on its way to <span className="font-medium break-words">{email}</span>. It works for 24 hours. If it doesn't come, look in the spam folder.
          </p>
        ) : (
          <p>
            Please confirm that <span className="font-medium break-words">{email}</span> is yours. If you forget your password, the link for a new one goes there.
          </p>
        )}
        <ErrorMessage error={send.error} />
      </div>
      <div className="flex items-center gap-2">
        {!send.isSuccess && (
          <Button look="secondary" onClick={() => send.mutate()} disabled={send.isPending}>
            Email me a link
          </Button>
        )}
        <Button look="quiet" onClick={() => setIsHidden(true)}>
          {send.isSuccess ? 'Close' : 'Later'}
        </Button>
      </div>
    </section>
  )
}
