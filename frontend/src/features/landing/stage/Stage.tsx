import { useEffect, useRef, type RefObject } from 'react'
import { parts } from '../sample'
import { atFirst, count, shapes, type Colour, type Label, type Piece, type Shape, type ShapeName, type Touch } from './shapes'

export type Stop = { id: string; shape: ShapeName; side: 'left' | 'right' }

/** Wide enough for words beside the shape. landing.css uses the same rule. */
const beside = '(min-width: 64rem), (orientation: landscape)'

type Rgb = [number, number, number]
/** Where a shape stands on the stage, in pixels. `half` is half the width of its square. */
type Place = { x: number; y: number; half: number }

const names: Colour[] = ['page', 'ink', 'muted', 'line', 'control', 'surface', 'rest', 'accent', 'penny', ...Object.keys(parts)]

const clamp = (value: number) => Math.min(1, Math.max(0, value))
const mix = (from: number, to: number, part: number) => from + (to - from) * part
const ease = (part: number) => (part < 0.5 ? 4 * part ** 3 : 1 - (-2 * part + 2) ** 3 / 2)

/** How far a scene is on its way to the next, when it stands still for the first and the last part of the way. */
const onTheWay = (part: number) => clamp((part - 0.24) / 0.52)

/** Reads the colours of the page as they are now, light or dark. */
function readColours(element: HTMLElement): Record<Colour, Rgb> {
  const probe = element.appendChild(document.createElement('span'))
  const all = names.map((name) => {
    const part = Object.values(parts).find(({ id }) => id === name)
    probe.style.color = part ? part.colour : `var(--${name})`
    const [red, green, blue] = getComputedStyle(probe).color.match(/[\d.]+/g)!.map(Number)
    return [name, [red, green, blue]] as [Colour, Rgb]
  })
  probe.remove()
  return Object.fromEntries(all)
}

/** The light on a ball, painted once and laid over every ball. */
function paintShine(): HTMLCanvasElement {
  const canvas = document.createElement('canvas')
  canvas.width = canvas.height = 96
  const paint = canvas.getContext('2d')!
  const light = paint.createRadialGradient(34, 28, 2, 48, 48, 48)
  light.addColorStop(0, 'rgb(255 255 255 / 0.55)')
  light.addColorStop(0.45, 'rgb(255 255 255 / 0)')
  light.addColorStop(1, 'rgb(0 0 0 / 0.3)')
  paint.fillStyle = light
  paint.arc(48, 48, 48, 0, Math.PI * 2)
  paint.fill()
  return canvas
}

/**
 * The picture behind the words. The same pieces stay on it all the way down the page, and scrolling moves them from one
 * shape to the next. It is only a picture: everything it shows is also said in the words of the scenes.
 */
export function Stage({ stops, scenes, choice, isPaused }: { stops: Stop[]; scenes: RefObject<HTMLElement | null>; choice: Omit<Touch, 'point'>; isPaused: boolean }) {
  const canvas = useRef<HTMLCanvasElement>(null)
  const paused = useRef(isPaused)
  const chosen = useRef(choice)
  const wake = useRef(() => {})

  useEffect(() => {
    paused.current = isPaused
    chosen.current = choice
    wake.current()
  }, [isPaused, choice])

  useEffect(() => {
    const element = canvas.current
    const paint = element?.getContext('2d')
    const words = scenes.current
    if (!element || !paint || !words) return

    const less = window.matchMedia('(prefers-reduced-motion: reduce)')
    const shine = paintShine()
    const pointer = { x: -9999, y: -9999 }
    let colours = readColours(element.parentElement!)
    let [width, height, scale] = [0, 0, 1]
    let middles: number[] = []
    let places: Place[] = []
    let isSeen = true
    let frame = 0
    let before = 0
    let time = 0
    let at = -1
    // The balls come out of the penny when the page opens.
    let opened = less.matches ? 1 : 0
    const shown = { gap: atFirst.gap, extra: atFirst.extra }
    const faded: string[] = []

    const measure = () => {
      ;[width, height] = [element.clientWidth, element.clientHeight]
      scale = Math.min(2, window.devicePixelRatio || 1)
      element.width = Math.round(width * scale)
      element.height = Math.round(height * scale)
      middles = [...words.children].map((scene) => {
        const box = scene.getBoundingClientRect()
        return box.top + window.scrollY + box.height / 2
      })
      const isBeside = window.matchMedia(beside).matches
      places = stops.map(({ side }) => {
        if (!isBeside) return { x: width / 2, y: 64 + height * 0.25, half: Math.min(width / 2 - 22, height * 0.215) }
        const away = Math.min(width, 1760) * 0.235
        return { x: width / 2 + (side === 'left' ? away : -away), y: 32 + height / 2, half: Math.min(width * 0.215, height / 2 - 72, 460) }
      })
      start()
    }

    /** The scene in the middle of the window, with the way to the next one behind the comma. */
    const target = () => {
      const middle = window.scrollY + height / 2
      const next = middles.findIndex((one) => one > middle)
      if (next === 0) return 0
      if (next < 0) return middles.length - 1
      return next - 1 + (middle - middles[next - 1]) / (middles[next] - middles[next - 1])
    }

    const fill = ([red, green, blue]: Rgb) => `rgb(${red | 0} ${green | 0} ${blue | 0})`

    const drawPiece = (x: number, y: number, one: Piece, half: number, colour: string, solid: number, isOutline = false) => {
      const [wide, high] = [one.width * half, one.height * half]
      if (solid <= 0.01 || wide <= 0 || high <= 0) return
      paint.globalAlpha = solid
      paint.setTransform(scale, 0, 0, scale, x * scale, y * scale)
      if (one.turn) paint.rotate(one.turn)
      paint.beginPath()
      const corner = (one.round * Math.min(wide, high)) / 2
      if (one.taper > 0.01) {
        const [left, right] = [(high * (1 - one.taper)) / 2, high / 2]
        paint.moveTo(0, -(left + right) / 2)
        paint.arcTo(wide / 2, -right, wide / 2, right, corner)
        paint.arcTo(wide / 2, right, -wide / 2, left, corner)
        paint.arcTo(-wide / 2, left, -wide / 2, -left, corner)
        paint.arcTo(-wide / 2, -left, wide / 2, -right, corner)
        paint.closePath()
      } else paint.roundRect(-wide / 2, -high / 2, wide, high, corner)
      if (isOutline) {
        paint.strokeStyle = colour
        paint.lineWidth = 1.5
        paint.stroke()
        return
      }
      paint.fillStyle = colour
      paint.fill()
      if (one.ball > 0.05) {
        paint.globalAlpha = solid * one.ball * (1 - one.haze * 0.8)
        paint.drawImage(shine, -wide / 2, -high / 2, wide, high)
      }
    }

    const drawLabel = (label: Label, place: Place, shown: number) => {
      const size = Math.min(25, Math.max(Math.min(13, place.half * 0.09), place.half * 0.06)) * (label.isBig ? 2.4 : 1)
      paint.setTransform(scale, 0, 0, scale, 0, 0)
      paint.globalAlpha = shown * (label.solid ?? 1)
      paint.font = `${label.isBig ? 600 : 500} ${size}px 'Anek Latin Variable', system-ui, sans-serif`
      paint.textAlign = label.align ?? 'left'
      paint.textBaseline = 'middle'
      paint.fillStyle = fill(colours[label.colour ?? 'ink'])
      paint.fillText(label.text, place.x + label.x * place.half, place.y + label.y * place.half)
    }

    /** What belongs to one shape only comes when its pieces have arrived. */
    const drawRest = (shape: Shape, place: Place, shown: number, isBack: boolean) => {
      if (shown <= 0) return
      if (isBack) shape.back?.forEach((one) => drawPiece(place.x + one.x * place.half, place.y + one.y * place.half, one, place.half, fill(colours[one.colour]), one.solid * shown, one.isOutline))
      else shape.labels?.forEach((label) => drawLabel(label, place, shown))
    }

    const draw = () => {
      paint.setTransform(1, 0, 0, 1, 0, 0)
      paint.clearRect(0, 0, element.width, element.height)

      const from = Math.min(stops.length - 1, Math.floor(at))
      const to = Math.min(stops.length - 1, from + 1)
      const way = from === to ? 0 : onTheWay(at - from)
      const [here, there] = [places[from], places[to]]
      const see = (index: number, { x, y, half }: Place) => shapes[stops[index].shape](time, { ...shown, point: { x: (pointer.x - x) / half, y: (pointer.y - y) / half } })
      const [first, second] = [see(from, here), see(to, there)]
      const [firstShown, secondShown] = [clamp(1 - way * 5), clamp(way * 5 - 4)]

      drawRest(first, here, firstShown, true)
      drawRest(second, there, secondShown, true)

      const moved = first.pieces.map((one, index) => {
        const next = second.pieces[index]
        // They leave one after the other, so the shape flows over instead of jumping.
        const late = ((index * 23) % count) / count
        // Without motion a shape fades out and the next one fades in, where it stands.
        const part = less.matches ? Math.round(way) : ease(clamp(way * 1.45 - late * 0.45))
        // On the way they are small, so that large cards and bars don't cover each other.
        const flight = less.matches ? 0 : Math.sin(part * Math.PI) ** 0.6
        const swing = less.matches ? 0 : Math.sin(part * Math.PI) * (index % 2 ? 1 : -1) * 0.16
        const half = mix(here.half, there.half, part)
        let x = mix(here.x + one.x * here.half, there.x + next.x * there.half, part)
        let y = mix(here.y + one.y * here.half, there.y + next.y * there.half, part) + swing * half
        // Pieces step aside for the pointer.
        const [awayX, awayY] = [x - pointer.x, y - pointer.y]
        const distance = Math.hypot(awayX, awayY)
        if (!less.matches && !paused.current && distance < 110 && distance > 0 && one.taper + next.taper === 0 && one.width < 0.4 && next.width < 0.4) {
          const push = ((1 - distance / 110) ** 2 * 26) / distance
          x += awayX * push
          y += awayY * push
        }
        // The penny is there first, and the others come out of it one by one.
        const out = opened >= 1 ? 1 : index === count - 1 ? 1 : 1 - (1 - clamp(opened * 1.8 - late * 0.8)) ** 4
        if (out < 1) {
          const source = first.pieces[count - 1]
          x = mix(here.x + source.x * here.half, x, out)
          y = mix(here.y + source.y * here.half, y, out)
        }
        const haze = mix(one.haze, next.haze, part)
        const [colour, other] = [colours[one.colour], colours[next.colour]]
        const tone = (channel: 0 | 1 | 2) => mix(mix(colour[channel], other[channel], part), colours.page[channel], haze)
        return {
          x,
          y,
          half,
          colour: fill([tone(0), tone(1), tone(2)]),
          piece: {
            ...one,
            width: mix(mix(one.width, next.width, part), 0.075, flight) * out,
            height: mix(mix(one.height, next.height, part), 0.075, flight) * out,
            round: mix(one.round, next.round, part),
            turn: mix(one.turn, next.turn, part),
            ball: mix(one.ball, next.ball, part),
            haze,
            taper: mix(one.taper, next.taper, part),
            depth: mix(one.depth, next.depth, part),
          },
          solid: mix(one.solid, next.solid, part) * (less.matches ? Math.abs(way * 2 - 1) : 1),
        }
      })
      moved.sort((one, other) => one.piece.depth - other.piece.depth)
      moved.forEach((one) => drawPiece(one.x, one.y, one.piece, one.half, one.colour, one.solid))

      drawRest(first, here, firstShown, false)
      drawRest(second, there, secondShown, false)
      paint.globalAlpha = 1
    }

    /** The words fade while the pieces cross behind them. */
    const fadeWords = (goal: number) => {
      ;[...words.children].forEach((scene, index) => {
        const text = scene.firstElementChild as HTMLElement
        const opacity = clamp(1 - (Math.abs(goal - index) - 0.22) / 0.2).toFixed(2)
        if (faded[index] === opacity) return
        faded[index] = opacity
        text.style.opacity = opacity
        // Words that can't be seen can't be pressed by accident. Keys still reach them, and that scrolls them into view.
        text.style.pointerEvents = opacity === '0.00' ? 'none' : ''
      })
    }

    const tick = (now: number) => {
      frame = 0
      const passed = Math.min(0.05, (now - before) / 1000)
      before = now
      const isStill = less.matches || paused.current
      if (!isStill) time += passed
      const goal = target()
      // The picture follows the scrolling softly.
      at = at < 0 || less.matches || Math.abs(goal - at) < 0.0005 ? goal : at + (goal - at) * (1 - Math.exp(-passed * 9))
      opened = isStill ? 1 : Math.min(1, opened + passed / 1.5)
      let isGliding = false
      for (const name of ['gap', 'extra'] as const) {
        const rest = chosen.current[name] - shown[name]
        const isThere = isStill || Math.abs(rest) < (name === 'gap' ? 0.004 : 10)
        shown[name] = isThere ? chosen.current[name] : shown[name] + rest * (1 - Math.exp(-passed * 10))
        isGliding ||= !isThere
      }
      fadeWords(goal)
      draw()
      if (isSeen && (!isStill || at !== goal || isGliding)) frame = requestAnimationFrame(tick)
    }

    const start = () => {
      if (frame || !isSeen || !middles.length) return
      before = performance.now()
      frame = requestAnimationFrame(tick)
    }
    wake.current = start

    const recolour = () => {
      colours = readColours(element.parentElement!)
      start()
    }
    const follow = (event: PointerEvent) => {
      ;[pointer.x, pointer.y] = [event.clientX, event.clientY - element.getBoundingClientRect().top]
      if (paused.current || less.matches) start()
    }
    // A finger points where it taps, until the page is scrolled.
    const scrolled = () => {
      if (!window.matchMedia('(hover: hover)').matches) [pointer.x, pointer.y] = [-9999, -9999]
      start()
    }

    const size = new ResizeObserver(measure)
    size.observe(element)
    size.observe(words)
    const sight = new IntersectionObserver(([entry]) => {
      isSeen = entry.isIntersecting
      start()
    })
    sight.observe(element)
    const theme = new MutationObserver(recolour)
    theme.observe(document.documentElement, { attributeFilter: ['data-theme'] })
    less.addEventListener('change', start)
    window.addEventListener('scroll', scrolled, { passive: true })
    window.addEventListener('pointerdown', follow, { passive: true })
    window.addEventListener('pointermove', follow, { passive: true })
    void document.fonts?.ready.then(start)

    return () => {
      cancelAnimationFrame(frame)
      wake.current = () => {}
      size.disconnect()
      sight.disconnect()
      theme.disconnect()
      less.removeEventListener('change', start)
      window.removeEventListener('scroll', scrolled)
      window.removeEventListener('pointerdown', follow)
      window.removeEventListener('pointermove', follow)
    }
  }, [stops, scenes])

  return <canvas ref={canvas} className="landing-stage" aria-hidden />
}
