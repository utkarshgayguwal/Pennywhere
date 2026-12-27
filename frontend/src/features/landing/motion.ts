import { gsap } from 'gsap'
import { ScrollTrigger } from 'gsap/ScrollTrigger'
import { useLayoutEffect, useRef, type RefObject } from 'react'

gsap.registerPlugin(ScrollTrigger)

export { gsap, ScrollTrigger }

export const moves = '(prefers-reduced-motion: no-preference)'
export const wideAndMoves = `(min-width: 64rem) and (min-height: 40rem) and ${moves}`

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
