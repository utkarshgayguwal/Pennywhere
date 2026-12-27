import { durationText } from '../loan'
import { atBank, everyMonth, forecast, gapAt, goal, loan, loanWith, month, payments, piece, printed, rupees, shares, spent, type Part } from '../sample'

/**
 * The shapes that the pieces of the page form. A shape says where each piece is at a moment, in a square from -1 to 1.
 * It knows nothing of scrolling or drawing: Stage.tsx does that, and moves each piece from one shape to the next.
 */
export type Colour = 'page' | 'ink' | 'muted' | 'line' | 'control' | 'surface' | 'rest' | 'accent' | 'penny' | Part['id']

export type Piece = {
  x: number
  y: number
  width: number
  height: number
  colour: Colour
  /** 0 has sharp corners, 1 is fully round. */
  round: number
  turn: number
  /** How solid it is, from 0 to 1. */
  solid: number
  /** 1 is shaded like a ball, 0 is flat. */
  ball: number
  /** How far away it is: 1 has the colour of the page. Unlike a piece that is not solid, it hides what lies behind it. */
  haze: number
  /** How much narrower the left end is, so that slices fit around a circle. */
  taper: number
  /** Pieces with more depth lie in front. */
  depth: number
}

export type BackPiece = Piece & { isOutline?: boolean }

export type Label = { x: number; y: number; text: string; align?: CanvasTextAlign; colour?: Colour; isBig?: boolean; solid?: number }

export type Shape = {
  /** Always the same number of pieces, so that none appears from nowhere. */
  pieces: Piece[]
  /** What lies behind them and only belongs to this shape. */
  back?: BackPiece[]
  labels?: Label[]
}

/** What the visitor does, as the picture shows it at this moment. The stage lets the numbers glide to a new choice. */
export type Touch = {
  /** Which payment is taken out of the statement. */
  gap: number
  /** Rupees paid on the loan above the usual, each month. */
  extra: number
  /** Where the pointer is in the square of this shape. */
  point: { x: number; y: number } | null
}

export const atFirst: Touch = { gap: 1, extra: 5000, point: null }

/** `time` is in seconds and stands still for someone who wants no motion. */
type Draw = (time: number, touch: Touch) => Shape

/** One for each ₹1,000 earned in the sample month. */
export const count = month.earned / piece

/** The one piece that is copper: the penny to follow. */
export const penny = count - 1

const indexes = Array.from({ length: count }, (_, index) => index)
const make = (values: Partial<BackPiece>): BackPiece => ({ x: 0, y: 0, width: 0.1, height: 0.1, colour: 'accent', round: 0.4, turn: 0, solid: 1, ball: 0, haze: 0, taper: 0, depth: 0, ...values })
const ball = (size: number, values: Partial<Piece>): Piece => make({ width: size, height: size, round: 1, ball: 1, ...values })

/** From 0 up to 1 and back to 0 while `moment` passes, and 0 at any other time. */
const bump = (moment: number) => (moment > 0 && moment < 1 ? Math.sin(moment * Math.PI) : 0)

/** Which of `length` things has its turn, and how far that turn is. */
const turnOf = (time: number, length: number, seconds: number) => {
  const passed = (time / seconds) % length
  return { index: Math.floor(passed), moment: passed % 1 }
}

/** Which share of the month each piece belongs to, and its place in that share. */
const owners = shares.flatMap(({ part, amount }, row) => Array.from({ length: amount / piece }, (_, place) => ({ part, row, place })))

const sphere: Draw = (time) => ({
  pieces: indexes.map((index) => {
    const y = 1 - (2 * (index + 0.5)) / count
    const ring = Math.sqrt(1 - y * y)
    const angle = index * Math.PI * (3 - Math.sqrt(5)) + 0.4 + time * 0.3
    const [x, z] = [Math.cos(angle) * ring, Math.sin(angle) * ring]
    // Leaning towards the reader shows that it is round.
    const lean = -0.38
    const [up, near] = [y * Math.cos(lean) - z * Math.sin(lean), y * Math.sin(lean) + z * Math.cos(lean)]
    return ball(0.165 + near * 0.045, { x: x * 0.86, y: up * 0.86, depth: near, haze: Math.min(0.78, Math.max(0, 0.36 - near * 0.46)), colour: index === penny ? 'penny' : 'accent' })
  }),
})

const statement: Draw = (time) => {
  const line = -0.7 + ((time * 0.28) % 1.35) * 1.15
  const columns = [
    { x: -0.62, width: 0.14 },
    { x: -0.43, width: 0.5 },
    { x: 0.16, width: 0.16 },
    { x: 0.42, width: 0.2 },
  ]
  return {
    back: [
      make({ width: 1.5, height: 1.9, colour: 'surface', round: 0.06 }),
      make({ width: 1.5, height: 1.9, colour: 'line', round: 0.06, isOutline: true }),
      make({ y: line, width: 1.5, height: 0.008, round: 0, solid: line < 0.86 ? 1 : 0 }),
    ],
    pieces: indexes.map((index) => {
      if (index < 2) return make({ x: index ? 0.5 : -0.42, y: -0.8, width: index ? 0.24 : 0.4, height: 0.06, colour: 'ink', round: 0.5 })
      const [row, column] = [Math.floor((index - 2) / 4), (index - 2) % 4]
      const y = -0.6 + row * 0.103
      const width = column === 1 ? 0.26 + ((row * 7) % 5) * 0.06 : columns[column].width
      const isRead = time > 0 && y < line
      return make({ x: columns[column].x + width / 2, y, width, height: 0.036, round: 1, colour: isRead && column === 1 ? owners[index].part.id : 'muted', solid: isRead || time === 0 ? 0.9 : 0.4 })
    }),
  }
}

const sorted: Draw = (time) => ({
  pieces: owners.map(({ part, row, place }) =>
    make({ x: -0.32 + place * 0.056, y: -0.84 + row * 0.24, width: 0.044, height: 0.13 * (1 + 0.35 * bump(((time * 0.5) % 2) * 1.6 - place * 0.06 - row * 0.09)), colour: part.id, round: 0.5 }),
  ),
  labels: shares.flatMap(({ part, amount }, row) => [
    { x: -1, y: -0.84 + row * 0.24, text: part.name.split(' ')[0], align: 'left' as const },
    { x: 1, y: -0.84 + row * 0.24, text: rupees(amount), align: 'right' as const, colour: 'muted' as const },
  ]),
})

/** The slice under the pointer, or -1. */
function pointedSlice(point: Touch['point']): number {
  if (!point) return -1
  const distance = Math.hypot(point.x, point.y)
  if (distance < 0.4 || distance > 0.88) return -1
  const around = (Math.atan2(point.y, point.x) / (Math.PI * 2) + 1.25) % 1
  const { part } = owners[Math.min(spent / piece - 1, Math.floor((around * spent) / piece))]
  return month.spending.findIndex((one) => one.part === part)
}

const pie: Draw = (time, { point }) => {
  const slices = spent / piece
  const now = turnOf(time, month.spending.length + 1, 1.7)
  const pointed = pointedSlice(point)
  // The first turn shows the total, so nothing is lifted.
  const lifted = month.spending[pointed >= 0 ? pointed : now.index - 1]
  const lift = pointed >= 0 ? 1 : Math.min(1, bump(now.moment) * 2)
  return {
    pieces: owners.map(({ part }, index) => {
      if (index >= slices) {
        const angle = ((index - slices) / (count - slices)) * Math.PI * 2 + time * 0.12
        return ball(0.035, { x: Math.cos(angle) * 0.95, y: Math.sin(angle) * 0.95, colour: 'control', ball: 0, solid: 0.6 })
      }
      const angle = ((index + 0.5) / slices) * Math.PI * 2 - Math.PI / 2
      const away = 0.62 + (lifted?.part === part ? 0.07 * lift : 0)
      return make({ x: Math.cos(angle) * away, y: Math.sin(angle) * away, width: 0.34, height: 0.118, taper: 0.43, turn: angle, colour: part.id, round: 0.3 })
    }),
    labels: [
      { x: 0, y: -0.05, text: lifted ? `${Math.round((lifted.amount / spent) * 100)}%` : rupees(spent), align: 'center', isBig: true },
      { x: 0, y: 0.12, text: lifted ? `${lifted.part.name.split(' ')[0]}, ${rupees(lifted.amount)}` : month.name, align: 'center', colour: 'muted' },
    ],
  }
}

const slot = (row: number) => -0.68 + row * 0.34

const cards: Draw = (time, { gap }) => {
  // A card is gone when the gap is in its place, and there again when the gap is one place away.
  const isThere = (row: number) => Math.min(1, Math.abs(row - gap))
  return {
    back: [make({ y: slot(gap), width: 1.9, height: 0.27, colour: 'penny', round: 0.4, isOutline: true })],
    // The pieces of a row lie on top of each other and make one card.
    pieces: indexes.map((index) => {
      if (index === penny) return ball(0.13, { x: -0.8, y: slot(gap) + 0.03 - Math.abs(Math.sin(time * 2.6)) * 0.07, colour: 'penny', depth: 2 })
      const row = index % payments.length
      return make({ y: slot(row), width: 1.9, height: 0.27, colour: 'rest', solid: isThere(row) })
    }),
    labels: [
      ...payments.flatMap(({ name }, row) => [
        { x: -0.84, y: slot(row), text: name, align: 'left' as const, solid: isThere(row) },
        { x: 0.84, y: slot(row), text: rupees(printed[row]), align: 'right' as const, solid: isThere(row) },
      ]),
      { x: -0.66, y: slot(gap), text: `${rupees(-gapAt(Math.round(gap)).missing)} is missing here`, align: 'left', colour: 'penny' },
    ],
  }
}

/** November 2026 starts on a Sunday, the last column. */
const days = 30
const dayPlace = (day: number) => ({ x: -0.81 + ((day + 5) % 7) * 0.27, y: -0.72 + Math.floor((day + 5) / 7) * 0.27 })

const calendar: Draw = (time) => {
  const now = turnOf(time, everyMonth.length, 1.6)
  const shown = everyMonth[now.index]
  return {
    back: everyMonth.map(({ day }) => make({ ...dayPlace(day), width: 0.23, height: 0.23, colour: 'line', isOutline: true })),
    pieces: indexes.map((index) => {
      const day = (index % days) + 1
      const payment = everyMonth.find((item) => item.day === day)
      if (!payment) return make({ ...dayPlace(day), width: 0.23, height: 0.23, colour: 'rest' })
      const { x, y } = dayPlace(day)
      // Only one of the pieces on a day hops, and the others hide behind it.
      const hop = payment === shown ? bump(now.moment * 1.4) * 0.1 : 0
      return ball(0.17, { x, y: y - hop, colour: payment.part.id, depth: 1 })
    }),
    labels: [
      ...['M', 'T', 'W', 'T', 'F', 'S', 'S'].map((text, column) => ({ x: -0.81 + column * 0.27, y: -0.94, text, align: 'center' as const, colour: 'muted' as const })),
      { x: -0.92, y: 0.88, text: shown.name, align: 'left' },
      { x: 0.92, y: 0.88, text: rupees(shown.amount), align: 'right' },
    ],
  }
}

const graph: Draw = (time) => {
  const { balances, known, months } = forecast
  const last = balances.length - 1
  const at = (step: number) => {
    const from = Math.min(last - 1, Math.floor(step))
    const value = balances[from] + (balances[from + 1] - balances[from]) * (step - from)
    return { x: -0.8 + (step / last) * 1.6, y: 0.62 - (value / 50000) * 1.2 }
  }
  const pulse = ((time * 0.35) % 1.4) * last
  // A bigger piece marks the end of each month.
  const marks = balances.map((_, step) => Math.round((step / last) * (count - 1)))
  return {
    back: [make({ y: 0.68, width: 1.9, height: 0.006, colour: 'control', round: 0 })],
    pieces: indexes.map((index) => {
      const step = (index / (count - 1)) * last
      const mark = marks.indexOf(index)
      const isKnown = mark >= 0 ? mark < known : step < known - 1
      const size = (mark >= 0 ? 0.11 : 0.034) * (1 + 0.6 * bump((step - pulse) * 1.5 + 0.5))
      const place = mark >= 0 ? at(mark) : at(step)
      return ball(size, { ...place, ball: mark >= 0 ? 1 : 0, depth: mark >= 0 ? 1 : 0, solid: mark >= 0 || isKnown ? 1 : 0.5, colour: isKnown ? 'accent' : 'transport' })
    }),
    labels: balances.flatMap((value, step) => [
      // Below a low point, because the line goes up from there.
      { x: at(step).x, y: at(step).y + (value < (balances[step - 1] ?? Infinity) ? 0.14 : -0.14), text: rupees(value), align: 'center' as const },
      { x: at(step).x, y: 0.8, text: months[step], align: 'center' as const, colour: 'muted' as const },
    ]),
  }
}

const blocks: Draw = (time) => {
  const filled = goal.saved / piece
  const all = goal.target / piece
  return {
    pieces: indexes.map((index) => {
      const place = Math.min(index, all - 1)
      const [row, column] = [Math.floor(place / 10), place % 10]
      const isFull = place < filled
      const lift = isFull ? bump(((time * 0.45) % 2) * 2.4 - (column + (5 - row)) * 0.11) * 0.03 : 0
      // Built from the bottom up. The next block to save for glows slowly.
      const solid = place === filled && time > 0 ? 0.55 + 0.45 * Math.sin(time * 3) : 1
      return make({ x: -0.81 + column * 0.18, y: 0.45 - row * 0.18 - lift, width: 0.155, height: 0.155, colour: isFull ? 'accent' : place === filled ? 'penny' : 'rest', solid: index > all - 1 ? 0 : solid, round: 0.3 })
    }),
    labels: [
      { x: -0.89, y: -0.72, text: goal.name, align: 'left' },
      { x: -0.89, y: 0.72, text: rupees(goal.saved), align: 'left' },
      { x: 0.89, y: 0.72, text: `of ${rupees(goal.target)}`, align: 'right', colour: 'muted' },
    ],
  }
}

/** What is owed after each year: as it is behind, and with the extra payments in front. */
const steps: Draw = (time, touch) => {
  const now = loan.years
  const paid = loanWith(touch.extra)
  const pitch = 1.9 / now.length
  const bar = (year: number, owed: bigint) => {
    // Only the height of a bar on the screen, so a plain number is exact enough.
    const height = (Number(owed / 100n) / 2000000) * 1.3
    return { x: -0.95 + (year + 0.5) * pitch, y: 0.8 - height / 2, width: pitch * 0.74, height }
  }
  // Each year keeps its place, and a year without a loan has no bar.
  const front = now.map((_, year) => bar(year, paid.years[year] ?? 0n))
  const hop = turnOf(time, paid.years.length, 0.55)
  const from = front[hop.index]
  const to = front[hop.index + 1] ?? { ...from, x: from.x + pitch, height: 0 }
  const top = (one: { height: number }) => 0.8 - one.height - 0.05
  return {
    back: [
      ...now.map((owed, year) => make({ ...bar(year, owed), colour: 'rest', round: 0.25 })),
      make({ x: -0.08, y: -0.88, width: 0.07, height: 0.07 }),
      make({ x: -0.08, y: -0.72, width: 0.07, height: 0.07, colour: 'rest' }),
    ],
    pieces: indexes.map((index) =>
      index === penny
        ? ball(0.1, { x: from.x + (to.x - from.x) * hop.moment, y: top(from) + (top(to) - top(from)) * hop.moment - bump(hop.moment) * 0.12, colour: 'penny', depth: 2 })
        : make({ ...front[index % front.length], round: 0.25 }),
    ),
    labels: [
      { x: 0, y: -0.88, text: `With extra: ${shortTime(paid.months)}` },
      { x: 0, y: -0.72, text: `Without: ${shortTime(loan.months)}`, colour: 'muted' },
      { x: -0.95, y: 0.92, text: 'Today', colour: 'muted' },
      { x: 0.95, y: 0.92, text: `Year ${now.length}`, align: 'right', colour: 'muted' },
    ],
  }
}

const shortTime = (months: number) => durationText(months).replace(/ years?/, 'y').replace(/ months?/, 'm')

const equal: Draw = (time) => {
  const each = atBank / piece
  return {
    pieces: indexes.map((index) => {
      if (index >= each * 2) {
        const place = index - each * 2
        const perLine = (count - each * 2) / 2
        return ball(0.055, { x: ((place % perLine) - (perLine - 1) / 2) * 0.062, y: place < perLine ? -0.18 : -0.04, colour: 'penny', ball: 0 })
      }
      const side = index < each ? -1 : 1
      const place = index % each
      const [row, column] = [Math.floor(place / 4), place % 4]
      // Both sides ripple at the same moment, because they are the same.
      const size = 0.145 * (1 + 0.16 * bump(((time * 0.5) % 1.6) * 2 - row * 0.12 - (side < 0 ? 3 - column : column) * 0.1))
      return ball(size, { x: side * 0.62 + (column - 1.5) * 0.17, y: -0.53 + row * 0.17, colour: side < 0 ? 'accent' : 'home' })
    }),
    labels: [
      { x: -0.62, y: 0.56, text: 'Your records', align: 'center', colour: 'muted' },
      { x: 0.62, y: 0.56, text: 'Your bank', align: 'center', colour: 'muted' },
      { x: -0.62, y: 0.72, text: rupees(atBank), align: 'center' },
      { x: 0.62, y: 0.72, text: rupees(atBank), align: 'center' },
    ],
  }
}

const lock: Draw = (time) => {
  const bow = 14
  // The bow opens a little and shuts again.
  const open = bump(((time * 0.3) % 1.5) * 2) * 0.1
  return {
    pieces: indexes.map((index) => {
      if (index === penny) return ball(0.36, { y: 0.38, colour: 'penny', depth: 2 })
      if (index < bow) {
        // Up one leg, around the top and down the other.
        const [radius, leg] = [0.42, 0.18]
        const walked = (index / (bow - 1)) * (2 * leg + Math.PI * radius) - leg
        const angle = Math.PI + Math.min(Math.PI, Math.max(0, walked / radius))
        const down = Math.max(0, -walked, walked - Math.PI * radius)
        return ball(0.12, { x: Math.cos(angle) * radius, y: -0.3 + Math.sin(angle) * radius + down - open, colour: 'control' })
      }
      // The penny is the keyhole and hides the one block that is not there.
      const place = index - bow < 19 ? index - bow : index - bow + 1
      const [row, column] = [Math.floor(place / 8), place % 8]
      return make({ x: (column - 3.5) * 0.165, y: -0.03 + row * 0.165, width: 0.145, height: 0.145, round: 0.35, colour: 'accent' })
    }),
  }
}

/** Places along the edge of a map pin: from the tip, around the head, and back to the tip. */
const pinEdge = (along: number, size: number) => {
  const tip = 1.2
  const radius = 0.62
  const side = Math.sqrt(tip * tip - radius * radius)
  const half = Math.PI - Math.acos(radius / tip)
  const length = 2 * side + 2 * half * radius
  const walked = along * length
  const touch = (sign: number) => ({ x: sign * Math.sin(half) * radius, y: -Math.cos(half) * radius })
  let place: { x: number; y: number }
  if (walked < side || walked > length - side) {
    const sign = walked < side ? -1 : 1
    const part = (walked < side ? walked : length - walked) / side
    place = { x: touch(sign).x * part, y: tip + (touch(sign).y - tip) * part }
  } else {
    const angle = -half + (walked - side) / radius
    place = { x: Math.sin(angle) * radius, y: -Math.cos(angle) * radius }
  }
  return { x: place.x * size, y: place.y * size - 0.28 }
}

const pin: Draw = (time) => {
  const outer = 38
  const inner = count - 1 - outer
  return {
    pieces: indexes.map((index) => {
      if (index === penny) return ball(0.36 * (1 + 0.06 * Math.sin(time * 2.4)), { y: -0.28, colour: 'penny', depth: 2 })
      const isOuter = index < outer
      const along = isOuter ? index / outer : (index - outer) / inner
      const size = (isOuter ? 0.115 : 0.1) * (1 + 0.3 * bump((((time * 0.4 + along) % 1) + 1) % 1 * 5))
      return ball(size, pinEdge(along, isOuter ? 1 : 0.7))
    }),
  }
}

export const shapes = { sphere, statement, sorted, pie, cards, calendar, graph, blocks, steps, equal, lock, pin } satisfies Record<string, Draw>
export type ShapeName = keyof typeof shapes
