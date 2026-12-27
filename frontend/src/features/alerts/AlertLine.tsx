import { Link } from 'react-router'
import type { Alert } from './data'
import { alertText } from './words'

export function AlertLine({ alert }: { alert: Alert }) {
  const { text, link, linkName } = alertText(alert)

  return (
    <>
      <p className="break-words">{text}</p>
      <Link to={link} className="mt-1 inline-block text-sm font-medium text-accent underline underline-offset-4">
        {linkName}
      </Link>
    </>
  )
}
