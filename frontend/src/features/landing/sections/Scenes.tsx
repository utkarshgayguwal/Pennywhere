import { useRef, useState } from 'react'
import { scenes } from '../content'
import { Action, wrap } from '../parts'
import { atFirst } from '../stage/shapes'
import { Stage } from '../stage/Stage'
import { ExtraChoice, GapChoice } from './TryIt'

/** All scenes share one stage. Each brings its words and the name of its shape. */
export function Scenes({ isPaused }: { isPaused: boolean }) {
  const words = useRef<HTMLDivElement>(null)
  const [choice, setChoice] = useState({ gap: atFirst.gap, extra: atFirst.extra })

  return (
    <div className="relative">
      <Stage stops={scenes} scenes={words} choice={choice} isPaused={isPaused} />
      <div ref={words} className="landing-scenes">
        {scenes.map(({ id, side, title, text, tryIt, points, hasAction }, index) => {
          const Heading = index === 0 ? 'h1' : 'h2'
          return (
            <section key={id} id={id} className={`landing-scene ${wrap}`} data-side={side}>
              <div>
                <Heading className={`landing-title ${index === 0 ? 'landing-title-first' : ''}`}>{title}</Heading>
                <p className="landing-text mt-4 max-w-[40ch] text-pretty text-muted lg:mt-6">{text}</p>
                {tryIt === 'gap' && <GapChoice value={choice.gap} onChange={(gap) => setChoice({ ...choice, gap })} />}
                {tryIt === 'loan' && <ExtraChoice value={choice.extra} onChange={(extra) => setChoice({ ...choice, extra })} />}
                {points && (
                  <ul className="landing-text mt-4 flex flex-wrap gap-x-6 gap-y-1 font-medium">
                    {points.map((point) => (
                      <li key={point}>{point}</li>
                    ))}
                  </ul>
                )}
                {hasAction && (
                  <div className="mt-5 lg:mt-8">
                    <Action to="/register" isLarge>
                      Create your account
                    </Action>
                  </div>
                )}
              </div>
            </section>
          )
        })}
      </div>
    </div>
  )
}
