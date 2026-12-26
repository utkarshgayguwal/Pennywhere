import { Link } from 'react-router'
import { useWidget } from '../features/dashboard/data'
import { formatRupees } from '../lib/money'
import type { Period } from '../lib/period'
import { Block } from './Block'

type Review = { count: number; money_in: string; money_out: string }

export function NeedsReviewWidget({ period }: { period: Period }) {
  const review = useWidget<Review>('needs_review', period)

  return (
    <Block title="Needs review" query={review}>
      {({ count, money_in, money_out }) =>
        count === 0 ? (
          <p className="mt-2">Every transaction in this period has a category.</p>
        ) : (
          <>
            <p className="mt-2">
              {count} {count === 1 ? 'transaction has' : 'transactions have'} no category yet: {formatRupees(money_out)} out and {formatRupees(money_in)} in.
            </p>
            <Link
              to={`/transactions?${new URLSearchParams({ needs_review: '1', ...period })}`}
              className="mt-2 inline-block text-sm font-medium text-accent underline underline-offset-4"
            >
              Choose their categories
            </Link>
          </>
        )
      }
    </Block>
  )
}
