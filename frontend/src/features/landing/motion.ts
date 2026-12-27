import { gsap } from 'gsap'
import { ScrollTrigger } from 'gsap/ScrollTrigger'
import { useLayoutEffect, useRef, type RefObject } from 'react'

gsap.registerPlugin(ScrollTrigger)

export { gsap, ScrollTrigger }

export const moves = '(prefers-reduced-motion: no-preference)'

/**
 * Runs an animation inside one part of the page and takes it back when the part leaves. The page is complete without it:
 * someone who asked their device for less motion sees the finished state, so `play` must only start from other values.
 */
export function useMotion<T extends HTMLElement>(play: (root: T) => void | (() => void), media: string = moves): RefObject<T | null> {
  const root = useRef<T>(null)
  const latest = useRef(play)

  useLayoutEffect(() => {
    const element = root.current
    if (!element || !window.matchMedia) return
    const context = gsap.matchMedia(element)
    context.add(media, () => latest.current(element))
    return () => context.revert()
  }, [media])

  return root
}

/** Parts marked with data-rise come up one after the other when they get into view. */
export function rise(root: HTMLElement): void {
  gsap.from(root.querySelectorAll('[data-rise]'), {
    y: 24,
    opacity: 0,
    duration: 0.8,
    ease: 'expo.out',
    stagger: 0.08,
    scrollTrigger: { trigger: root, start: 'top 78%', once: true },
  })
}

/** Coins fall from above onto their piles, the lowest ones first. */
export function dropCoins(root: HTMLElement, options: gsap.TimelineVars = {}): gsap.core.Timeline {
  const timeline = gsap.timeline(options)
  root.querySelectorAll('[data-pile]').forEach((pile, place) => {
    const start = place * 0.05
    timeline
      .from(pile.querySelectorAll('[data-coin]'), { y: () => -window.innerHeight * 0.9, rotation: (index) => (index % 2 ? 14 : -14), duration: 0.55, ease: 'power2.in', stagger: 0.035 }, start)
      .from(pile.querySelectorAll('p'), { opacity: 0, y: 12, duration: 0.5, ease: 'expo.out' }, start)
  })
  return timeline
}
