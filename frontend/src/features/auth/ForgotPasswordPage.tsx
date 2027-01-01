import type { FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { api, fieldError } from '../../lib/api'
import { AuthLink, AuthShell } from './AuthShell'

export function ForgotPasswordPage() {
  const ask = useMutation({ mutationFn: (email: string) => api<null>('POST', '/forgot-password', { email }) })

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    ask.mutate(String(new FormData(event.currentTarget).get('email')))
  }

  if (ask.isSuccess) {
    return (
      <AuthShell title="Check your email">
        <div role="status" className="mt-4 space-y-3">
          <p>
            If <strong className="font-medium break-words">{ask.variables}</strong> has an account, a link to choose a new password is on its way. It works
            for 60 minutes.
          </p>
          <p className="text-sm text-muted">Nothing after a few minutes? Look in the spam folder, and check the address for typing mistakes.</p>
        </div>
        <div className="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
          <Button look="secondary" onClick={() => ask.reset()}>
            Try another email
          </Button>
          <AuthLink to="/sign-in">Back to sign in</AuthLink>
        </div>
      </AuthShell>
    )
  }

  return (
    <AuthShell title="Forgot your password?">
      <p className="mt-2 text-muted">Enter your email, and we'll send you a link to choose a new one.</p>
      <form onSubmit={submit} className="mt-6 space-y-5">
        <TextField label="Email" name="email" type="email" autoComplete="email" required error={fieldError(ask.error, 'email')} />
        <ErrorMessage error={ask.error} />
        <Button type="submit" className="w-full" disabled={ask.isPending}>
          Send the link
        </Button>
      </form>
      <p className="mt-6 text-sm">
        <AuthLink to="/sign-in">Back to sign in</AuthLink>
      </p>
    </AuthShell>
  )
}
