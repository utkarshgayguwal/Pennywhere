import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import type { Person } from '../features/people/data'
import { balanceText } from '../features/people/words'
import { formatRupees } from '../lib/money'
import type { Period } from '../lib/period'
import { Block } from './Block'

type Data = { owed_to_you: string; you_owe: string; count: number; items: Person[] }

export function PeopleWidget({ title, period }: { title: string; period: Period }) {
  const people = useWidget<Data>('people', period)

  return (
    <Block title={title} query={people}>
      {({ owed_to_you, you_owe, count, items }) => (
        <>
          {count === 0 ? (
            <p className="mt-2">Nobody owes anything.</p>
          ) : (
            <>
              <p className="mt-1 text-sm text-muted">
                As of today, whatever period you chose. {formatRupees(owed_to_you)} is owed to you, and you owe {formatRupees(you_owe)}
                {count > items.length ? `. The largest ${items.length} of ${count} people:` : '.'}
              </p>
              <ul className="mt-2">
                {items.map((person) => (
                  <li key={person.id} className="flex justify-between gap-4 border-b border-line py-2">
                    <span className="min-w-0 break-words">{person.name}</span>
                    <span className="shrink-0 tabular-nums">{balanceText(person.balance)}</span>
                  </li>
                ))}
              </ul>
            </>
          )}
          <Link to="/people" className="mt-3 inline-block text-sm font-medium text-accent underline underline-offset-4">
            See who owes what
          </Link>
        </>
      )}
    </Block>
  )
}
