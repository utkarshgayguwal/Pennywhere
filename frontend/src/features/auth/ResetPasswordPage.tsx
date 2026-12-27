import type { FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { api, fieldError } from '../../lib/api'
import { AuthLink, AuthShell } from './AuthShell'
import { endSession } from './session'

/** Opened from the link in the email, also by someone who is still signed in here. */
export function ResetPasswordPage() {
  const [link] = useSearchParams()
  const token = link.get('token')
  const email = link.get('email')
  const client = useQueryClient()
  const reset = useMutation({
    mutationFn: (values: Record<string, unknown>) => api<null>('POST', '/reset-password', { ...values, token, email }),
    // The server has signed the user out everywhere, which includes this browser.
    onSuccess: () => endSession(client),
  })

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    reset.mutate(Object.fromEntries(new FormData(event.currentTarget)))
  }

  if (reset.isSuccess) {
    return (
      <AuthShell title="Your password is changed">
        <p role="status" className="mt-4">
          You are signed out on every device. Sign in with the new password.
        </p>
        <p className="mt-6 text-sm">
          <AuthLink to="/sign-in">Go to sign in</AuthLink>
        </p>
      </AuthShell>
    )
  }

  const linkProblem = !token || !email ? 'This link is not complete. Open it from the email again, or ask for a new one.' : fieldError(reset.error, 'token')

  if (linkProblem) {
    return (
      <AuthShell title="This link doesn't work">
        <p role="alert" className="mt-4">
          {linkProblem}
        </p>
        <p className="mt-6 text-sm">
          <AuthLink to="/forgot-password">Get a new link</AuthLink>
        </p>
      </AuthShell>
    )
  }

  return (
    <AuthShell title="Choose a new password">
      <p className="mt-2 text-muted">
        For <span className="break-words text-ink">{email}</span>. This signs you out on every device.
      </p>
      <form onSubmit={submit} className="mt-6 space-y-5">
        {/* Tells a password manager which account to update. */}
        <input type="email" autoComplete="username" value={email ?? ''} readOnly hidden />
        <TextField
          label="New password"
          name="password"
          type="password"
          autoComplete="new-password"
          minLength={10}
          hint="At least 10 characters."
          required
          error={fieldError(reset.error, 'password')}
        />
        <TextField label="New password again" name="password_confirmation" type="password" autoComplete="new-password" required />
        <ErrorMessage error={reset.error} />
        <Button type="submit" className="w-full" disabled={reset.isPending}>
          Save new password
        </Button>
      </form>
    </AuthShell>
  )
}
