import { ApiError } from '../lib/api'

/** Shows a failure that does not belong to one field. Field errors appear beside their fields instead. */
export function ErrorMessage({ error }: { error: unknown }) {
  if (!error || (error instanceof ApiError && Object.keys(error.errors).length > 0)) return null
  return (
    <p role="alert" className="text-sm text-danger">
      {error instanceof Error ? error.message : 'Something went wrong. Please try again.'}
    </p>
  )
}
