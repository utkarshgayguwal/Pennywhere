import { useEffect } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useLocation, useParams } from 'react-router'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { api, ApiError } from '../../lib/api'
import { AuthLink, AuthShell } from './AuthShell'
import { userKey, useUser } from './session'

/** Opened from the link in the email, often on a device where the user is not signed in. */
export function ConfirmEmailPage() {
  const { id, hash } = useParams()
  const { search } = useLocation()
  const client = useQueryClient()
  const isSignedIn = Boolean(useUser().data)
  // A query, not a mutation, so that the link is sent once even if the page starts twice. Sending it again is harmless.
  const { isSuccess, error, refetch } = useQuery({
    queryKey: ['confirm-email', id, hash, search],
    queryFn: async () => {
      await api<null>('POST', `/email/confirm/${id}/${hash}${search}`)
      return true
    },
    retry: false,
    staleTime: Infinity,
  })

  useEffect(() => {
    if (isSuccess && isSignedIn) client.invalidateQueries({ queryKey: userKey })
  }, [isSuccess, isSignedIn, client])

  const next = <AuthLink to={isSignedIn ? '/' : '/sign-in'}>{isSignedIn ? 'Go to your dashboard' : 'Go to sign in'}</AuthLink>

  if (isSuccess) {
    return (
      <AuthShell title="Your email is confirmed">
        <p role="status" className="mt-4">
          If you ever forget your password, the link for a new one goes to this address.
        </p>
        <p className="mt-6 text-sm">{next}</p>
      </AuthShell>
    )
  }

  if (error instanceof ApiError && error.status === 403) {
    return (
      <AuthShell title="This link doesn't work">
        <p role="alert" className="mt-4">
          It is older than 24 hours, or not complete. {isSignedIn ? 'Ask' : 'Sign in, then ask'} for a new link at the top of any screen.
        </p>
        <p className="mt-6 text-sm">{next}</p>
      </AuthShell>
    )
  }

  if (error) {
    return (
      <AuthShell title="Not confirmed yet">
        <div className="mt-4 space-y-4">
          <ErrorMessage error={error} />
          <Button onClick={() => refetch()}>Try again</Button>
        </div>
      </AuthShell>
    )
  }

  return (
    <AuthShell title="Confirming your email…">
      <p className="mt-4 text-muted">This takes a moment.</p>
    </AuthShell>
  )
}
