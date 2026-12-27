import { useState } from 'react'
import { formatDate } from '../../../lib/date'
import { gsap, useMotion } from '../motion'
import { heroRows, parts, rupees } from '../sample'

const days = ['2026-11-01', '2026-11-02', '2026-11-04', '2026-11-05', '2026-11-06', '2026-11-07']
const groups = [parts.earned, parts.home, parts.invested, parts.food, parts.transport]
const biggest = Math.max(...heroRows.map((row) => Math.abs(row.amount)))

/** What Pennywhere does, in six payments: each row of the statement gets a clean name and goes to its category. */
export function SortingStage() {
  // Everything is sorted from the start, so the picture is complete without the animation.
  const [sorted, setSorted] = useState(heroRows.length)
  const [round, setRound] = useState(0)

  return (
    <div role="group" aria-label="An example with made-up payments">
      <Sorting key={round} sorted={sorted} onSorted={setSorted} />
      <button type="button" className="mt-3 text-base text-muted underline underline-offset-4 hover:text-ink motion-reduce:hidden" onClick={() => setRound(round + 1)}>
        Play again
      </button>
    </div>
  )
}

function Sorting({ sorted, onSorted }: { sorted: number; onSorted: (count: number) => void }) {
  const root = useMotion<HTMLDivElement>((stage) => {
    // A flight that is still in the air when someone plays it again must not count in the new round.
    let isOver = false
    onSorted(0)
    const find = (selector: string) => stage.querySelector<HTMLElement>(selector)!
    const timeline = gsap.timeline({ delay: 1.1, scrollTrigger: { trigger: stage, start: 'top 85%', once: true } })

    heroRows.forEach((row, index) => {
      timeline.call(
        () => {
          if (isOver) return
          // Measured only now, so that a turned phone or a late font doesn't send it to the wrong place.
          const chip = find(`[data-chip="${index}"]`)
          const box = stage.getBoundingClientRect()
          const place = (element: HTMLElement) => {
            const at = element.getBoundingClientRect()
            return { x: at.right - box.left - chip.offsetWidth, y: at.top - box.top + (at.height - chip.offsetHeight) / 2 }
          }
          const [from, to] = [place(find(`[data-amount="${index}"]`)), place(find(`[data-total="${row.part.id}"]`))]
          gsap.fromTo(chip, { ...from, opacity: 1, scale: 1 }, { keyframes: { x: [from.x, to.x], y: [from.y, Math.min(from.y, to.y) - 28, to.y], easeEach: 'power2.inOut' }, duration: 0.7 })
          gsap.to(chip, { opacity: 0, scale: 0.9, duration: 0.15, delay: 0.62, onComplete: () => { if (!isOver) onSorted(index + 1) } })
        },
        [],
        index * 0.62,
      )
    })
    return () => {
      isOver = true
      onSorted(heroRows.length)
    }
  })

  const done = heroRows.slice(0, sorted)
  const totalOf = (id: string) => done.reduce((sum, row) => (row.part.id === id ? sum + Math.abs(row.amount) : sum), 0)
  const left = done.reduce((sum, row) => sum + row.amount, 0)

  return (
    <div ref={root} className="relative grid grid-cols-1 gap-4 lg:grid-cols-[1.25fr_1fr] lg:gap-6">
      <div className="rounded-xl border border-line bg-surface p-4 sm:p-6">
        <p className="flex justify-between gap-4 text-base text-muted">
          <span>A sample bank statement</span>
          <span>PDF, page 1</span>
        </p>
        <ol className="mt-3 text-base">
          {heroRows.map((row, index) => {
            const isSorted = index < sorted
            return (
              <li key={row.raw} className="flex items-center gap-3 border-t border-line py-2.5 sm:gap-5">
                <span className="hidden w-24 shrink-0 text-muted tabular-nums sm:block">{formatDate(days[index])}</span>
                <span className="relative min-w-0 flex-1">
                  <span className={`landing-glide block truncate ${isSorted ? 'text-sm text-muted' : 'translate-y-3'}`}>{row.raw}</span>
                  <span className={`landing-glide flex min-w-0 items-center gap-2 font-semibold ${isSorted ? '' : 'translate-y-1 opacity-0'}`}>
                    <span className="size-2.5 shrink-0 rounded-sm" style={{ background: row.part.colour }} />
                    <span className="truncate">
                      {row.name}, <span className="font-normal">{row.part.name}</span>
                    </span>
                  </span>
                </span>
                <span data-amount={index} className="shrink-0 tabular-nums">
                  {row.amount > 0 ? '+' : '−'}
                  {rupees(Math.abs(row.amount))}
                </span>
              </li>
            )
          })}
        </ol>
      </div>

      <div className="flex flex-col rounded-xl bg-(--deep) p-4 text-white sm:p-6">
        <p className="text-base text-(--deep-muted)">Left after these payments</p>
        <p className="landing-title mt-1 text-5xl tabular-nums sm:text-6xl">{rupees(left)}</p>
        <ul className="mt-6 flex grow flex-col justify-end gap-4 text-base">
          {groups.map((part) => {
            const total = totalOf(part.id)
            return (
              <li key={part.id}>
                <span className="flex justify-between gap-4">
                  {part.name}
                  <span data-total={part.id} className={`landing-glide tabular-nums ${total > 0 ? '' : 'opacity-50'}`}>
                    {rupees(total)}
                  </span>
                </span>
                <span className="mt-1.5 block h-2 overflow-hidden rounded-full bg-(--deep-line)" aria-hidden>
                  <span className="landing-glide block h-full rounded-full bg-(--deep-bright)" style={{ width: `${(total / biggest) * 100}%` }} />
                </span>
              </li>
            )
          })}
        </ul>
      </div>

      {heroRows.map((row, index) => (
        <span
          key={row.raw}
          data-chip={index}
          aria-hidden
          className="pointer-events-none absolute top-0 left-0 z-10 rounded-md bg-accent px-2.5 py-1 text-base font-semibold whitespace-nowrap text-accent-ink tabular-nums opacity-0 shadow-[0_6px_16px_rgb(0_0_0/0.2)]"
        >
          {rupees(Math.abs(row.amount))}
        </span>
      ))}
    </div>
  )
}
