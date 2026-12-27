import { useState } from 'react'
import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { useAsk } from './data'
import { examples } from './words'

type Props = { asked?: string; showExamples?: boolean; onAsked?: () => void }

export function AskForm({ asked = '', showExamples = true, onAsked }: Props) {
  const ask = useAsk()
  const [text, setText] = useState(asked)
  const [known, setKnown] = useState(asked)

  // The question also changes from outside: a suggestion, or the browser's back button.
  if (asked !== known) {
    setKnown(asked)
    setText(asked)
  }

  function send(question: string) {
    setText(question)
    onAsked?.()
    ask.mutate(question)
  }

  return (
    <>
      <form
        className="flex items-start gap-3"
        onSubmit={(event) => {
          event.preventDefault()
          send(text.trim())
        }}
      >
        <div className="min-w-0 flex-1">
          <TextField label="Ask a question" value={text} maxLength={200} autoComplete="off" error={fieldError(ask.error, 'ask')} onChange={(event) => setText(event.target.value)} />
        </div>
        <Button type="submit" className="mt-6 h-[2.625rem]" disabled={ask.isPending}>
          Ask
        </Button>
      </form>
      <ErrorMessage error={ask.error} />
      {showExamples && <Questions label="For example:" questions={examples} onAsk={send} />}
    </>
  )
}

export function Questions({ label, questions, onAsk }: { label: string; questions: string[]; onAsk: (question: string) => void }) {
  return (
    <div className="mt-2 flex flex-wrap items-baseline gap-x-4 gap-y-1 text-sm">
      <span className="text-muted">{label}</span>
      {questions.map((question) => (
        <button key={question} type="button" className="text-left font-medium text-accent underline underline-offset-4" onClick={() => onAsk(question)}>
          {question}
        </button>
      ))}
    </div>
  )
}
