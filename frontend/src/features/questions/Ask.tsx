import { Link, useSearchParams } from 'react-router'
import { ErrorMessage } from '../../components/Message'
import { formatDate } from '../../lib/date'
import { formatRupees } from '../../lib/money'
import { AskForm, Questions } from './AskForm'
import { listWith, useAnswer, useAsk, type Answer, type Understood } from './data'
import { differenceText, lineName, otherWay, spanName } from './words'

const link = 'font-medium text-accent underline underline-offset-4'
const listNames = { categories: 'categories', payees: 'shops and people' }

/** The question box above the list of transactions. The list below shows the payments the answer is made of. */
export function Ask({ onAsked }: { onAsked: () => void }) {
  const [params] = useSearchParams()
  const asked = params.get('ask') ?? ''
  const answer = useAnswer(asked)

  return (
    <section aria-label="Ask a question" className="mt-6">
      <AskForm asked={asked} showExamples={asked === '' || (answer.data?.is_understood === false && answer.data.suggestions.length === 0)} onAsked={onAsked} />
      <div role="status">
        <ErrorMessage error={answer.error} />
        {asked !== '' && answer.data && <Reply answer={answer.data} asked={asked} />}
      </div>
    </section>
  )
}

function Reply({ answer, asked }: { answer: Answer; asked: string }) {
  const ask = useAsk()

  if (!answer.is_understood) {
    return (
      <div className="mt-4 rounded-lg border border-line bg-surface p-5">
        <p className="font-medium">{answer.reason}</p>
        {answer.suggestions.length > 0 ? (
          <Questions label="Did you mean:" questions={answer.suggestions} onAsk={ask.mutate} />
        ) : (
          <p className="mt-1 text-sm text-muted">
            {answer.filters.search ? (
              <>
                You can{' '}
                <Link to={`/transactions?${new URLSearchParams(answer.filters)}`} className={link}>
                  search your payments for “{answer.filters.search}”
                </Link>
                , or use the filters below.
              </>
            ) : (
              'You can also use the filters below.'
            )}
          </p>
        )}
      </div>
    )
  }

  return (
    <div className="mt-4 rounded-lg border border-line bg-surface p-5">
      {answer.shape === 'top' ? <TopList answer={answer} asked={asked} /> : <Amounts answer={answer} asked={asked} />}
      {answer.records_until && <p className="mt-3 text-sm text-muted">Your statements here end on {formatDate(answer.records_until)}, so later payments may be missing.</p>}
    </div>
  )
}

function Amounts({ answer, asked }: { answer: Extract<Understood, { shape: 'amount' | 'compare' }>; asked: string }) {
  const { lines, difference } = answer

  return (
    <>
      <div className="grid grid-cols-2 gap-6">
        {lines.map((line) => {
          const other = otherWay(line)
          return (
            <div key={`${line.name} ${line.from} ${line.verb}`}>
              <p className="text-sm text-muted">{lineName(line)}</p>
              <p className="mt-1 text-2xl font-semibold tabular-nums">
                {formatRupees(line.amount)} <span className="text-base font-normal">{line.verb}</span>
              </p>
              {other && <p className="mt-1 text-sm">{other}</p>}
              {lines.length > 1 && line.is_running && <p className="mt-1 text-sm text-muted">This period is not over yet.</p>}
              {lines.length > 1 && (
                <Link to={listWith(asked, line.filters)} className={`mt-2 inline-block text-sm ${link}`} aria-label={`Show payments: ${lineName(line)}`}>
                  Show payments
                </Link>
              )}
            </div>
          )
        })}
      </div>
      {difference !== null && <p className="mt-4">{differenceText(lines[0], lines[1], difference)}</p>}
    </>
  )
}

function TopList({ answer, asked }: { answer: Extract<Understood, { shape: 'top' }>; asked: string }) {
  const { items } = answer

  if (items.length === 0) return <p>Nothing spent in {spanName(answer)}.</p>

  return (
    <>
      <p className="text-sm text-muted">
        Largest {listNames[answer.top_of]}, {spanName(answer)}. In all you spent {formatRupees(answer.spent)}.
      </p>
      <ol className="mt-2 max-w-xl">
        {items.map((item) => (
          <li key={Object.values(item.filters).join()} className="flex items-baseline justify-between gap-6 border-b border-line py-2 last:border-0">
            <Link to={listWith(asked, item.filters)} className={`min-w-0 break-words ${link}`}>
              {item.name}
            </Link>
            <span className="tabular-nums">{formatRupees(item.amount)}</span>
          </li>
        ))}
      </ol>
    </>
  )
}
