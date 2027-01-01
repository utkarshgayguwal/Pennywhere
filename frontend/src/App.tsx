import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router'
import { Button } from './components/Button'
import { ErrorMessage } from './components/Message'
import { AuthPage } from './features/auth/AuthPage'
import { ConfirmEmailPage } from './features/auth/ConfirmEmailPage'
import { ForgotPasswordPage } from './features/auth/ForgotPasswordPage'
import { ResetPasswordPage } from './features/auth/ResetPasswordPage'
import { useUser } from './features/auth/session'
import { isDesktop } from './lib/desktop'

// A visitor doesn't wait for the app and its charts, and someone who has signed in doesn't wait for the landing page.
const LandingPage = lazy(() => import('./features/landing/LandingPage').then((file) => ({ default: file.LandingPage })))
const SignedInApp = lazy(() => import('./SignedInApp').then((file) => ({ default: file.SignedInApp })))

export default function App() {
  return (
    <Routes>
      {/* Links in emails are opened signed in or not, and a page must not restart when that changes. */}
      <Route path="/forgot-password" element={<ForgotPasswordPage />} />
      <Route path="/reset-password" element={<ResetPasswordPage />} />
      <Route path="/confirm-email/:id/:hash" element={<ConfirmEmailPage />} />
      <Route path="*" element={<Site />} />
    </Routes>
  )
}

function Site() {
  const user = useUser()

  if (user.isPending) return null

  if (user.isError) {
    return (
      <main className="space-y-4 p-8">
        <ErrorMessage error={user.error} />
        <Button onClick={() => user.refetch()}>Try again</Button>
      </main>
    )
  }

  if (!user.data) {
    return (
      <Routes>
        <Route
          path="/"
          element={
            isDesktop ? (
              <Navigate to="/sign-in" replace />
            ) : (
              <Suspense>
                <LandingPage />
              </Suspense>
            )
          }
        />
        <Route path="/register" element={<AuthPage key="register" mode="register" />} />
        <Route path="/sign-in" element={<AuthPage key="sign-in" mode="sign-in" />} />
        <Route path="*" element={<Navigate to="/sign-in" replace />} />
      </Routes>
    )
  }

  return (
    <Suspense>
      <SignedInApp user={user.data} />
    </Suspense>
  )
}
