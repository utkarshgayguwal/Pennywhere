import { useWidget } from '../features/dashboard/data'
import type { Period } from '../lib/period'
import { Block } from './Block'
import { tellStory, type Story } from './story'

export function MoneyStoryWidget({ title, period }: { title: string; period: Period }) {
  const story = useWidget<Story>('money_story', period)

  return (
    <Block title={title} query={story}>
      {(data) => (
        <div className="mt-2 max-w-prose space-y-1">
          {tellStory(data).map((sentence) => (
            <p key={sentence} className="break-words">
              {sentence}
            </p>
          ))}
        </div>
      )}
    </Block>
  )
}
