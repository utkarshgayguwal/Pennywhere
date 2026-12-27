import { useRef, useState } from 'react'
import { scenes } from '../content'
import { Action, wrap } from '../parts'
import { Stage } from '../stage/Stage'

/** All scenes share one stage. Each brings its words and the name of its shape. */
export function Scenes() {
  const words = useRef<HTMLDivElement>(null)
  const [isPaused, setPaused] = useState(false)

  return (
    <div className="relative">
      <Stage stops={scenes} scenes={words} isPaused={isPaused} />
      <div ref={words} className="landing-scenes">
        {scenes.map(({ id, side, title, text, points, hasAction }, index) => {
          const Heading = index === 0 ? 'h1' : 'h2'
          return (
            <section key={id} id={id} className={`landing-scene ${wrap}`} data-side={side}>
              <div>
                <Heading className={`landing-title ${index === 0 ? 'landing-title-first' : ''}`}>{title}</Heading>
                <p className="mt-4 max-w-[40ch] text-lg text-pretty text-muted sm:text-xl lg:mt-6">{text}</p>
                {points && (
                  <ul className="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-lg font-medium sm:text-xl">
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
      {/* Someone whose device asks for less motion sees no motion, so there is nothing to pause. */}
      <div className="landing-pause">
        <button type="button" aria-pressed={isPaused} aria-label="Pause the moving pictures" title={isPaused ? 'Play' : 'Pause'} className="pointer-events-auto grid size-11 place-items-center rounded-full border border-control bg-page text-muted hover:text-ink" onClick={() => setPaused(!isPaused)}>
          <svg viewBox="0 0 24 24" className="size-5" fill="currentColor" aria-hidden>
            {isPaused ? <path d="M8 5v14l11-7Z" /> : <path d="M7 5h3.5v14H7Zm6.5 0H17v14h-3.5Z" />}
          </svg>
        </button>
      </div>
    </div>
  )
}
