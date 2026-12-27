import { useRef, type FormEvent } from 'react'
import { Link } from 'react-router'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { Logo } from '../../components/Logo'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { canUsePasskeys, passkeyProblem, usePasskeySignIn } from '../passkeys/data'
import { useSignIn } from './session'

export function AuthPage({ mode }: { mode: 'sign-in' | 'register' }) {
  const registering = mode === 'register'
  const signIn = useSignIn(registering ? '/register' : '/login')
  const passkey = usePasskeySignIn()
  const passkeyError = passkeyProblem(passkey.error)
  const remember = useRef<HTMLInputElement>(null)
  const { error } = signIn

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    signIn.mutate({ ...Object.fromEntries(form), ...(registering ? {} : { remember: form.has('remember') }) })
  }

  return (
    <main className="mx-auto flex min-h-dvh w-full max-w-sm flex-col justify-center px-4 py-12">
      <p className="mb-8 text-lg">
        <Link to="/" title="About Pennywhere">
          <Logo />
        </Link>
      </p>
      <h1 className="text-2xl font-semibold">{registering ? 'Create your account' : 'Sign in'}</h1>
      <form onSubmit={submit} className="mt-6 space-y-5">
        {registering && <TextField label="Name" name="name" autoComplete="name" required error={fieldError(error, 'name')} />}
        <TextField label="Email" name="email" type="email" autoComplete="email" required error={fieldError(error, 'email')} />
        <TextField
          label="Password"
          name="password"
          type="password"
          autoComplete={registering ? 'new-password' : 'current-password'}
          minLength={registering ? 10 : undefined}
          hint={registering ? 'At least 10 characters.' : undefined}
          required
          error={fieldError(error, 'password')}
        />
        {registering ? (
          <TextField label="Password again" name="password_confirmation" type="password" autoComplete="new-password" required />
        ) : (
          <label className="flex items-center gap-2 text-sm pointer-coarse:min-h-11">
            <input ref={remember} type="checkbox" name="remember" className="size-4 accent-accent" />
            Keep me signed in on this device
          </label>
        )}
        <ErrorMessage error={error} />
        <Button type="submit" className="w-full" disabled={signIn.isPending || passkey.isPending}>
          {registering ? 'Create account' : 'Sign in'}
        </Button>
      </form>

      {!registering && canUsePasskeys() && (
        <div className="mt-3 space-y-3">
          <Button look="secondary" className="w-full" disabled={signIn.isPending || passkey.isPending} onClick={() => passkey.mutate(remember.current?.checked ?? false)}>
            {passkey.isPending ? 'Waiting for your device…' : 'Sign in with a passkey'}
          </Button>
          {passkeyError && (
            <p role="alert" className="text-sm text-danger">
              {passkeyError}
            </p>
          )}
        </div>
      )}

      <p className="mt-6 text-sm text-muted">
        {registering ? 'Already have an account?' : 'New here?'}{' '}
        <Link to={registering ? '/sign-in' : '/register'} className="inline-block font-medium text-accent underline underline-offset-4 pointer-coarse:py-2">
          {registering ? 'Sign in' : 'Create an account'}
        </Link>
      </p>
    </main>
  )
}
