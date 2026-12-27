import { ResponsiveContainer, Sankey, type SankeyNodeOptions } from 'recharts'
import { chartSize, formatRupees } from '../../lib/money'
import { flowName, type Flow, type FlowKind, type MoneyFlow } from './data'

/** More bands than this on one side are too thin to read, so the rest share one. The lists below name them all. */
const MAX_BANDS = 8

type Band = { name: string; label: string; size: number; colour: string }

const colours: Partial<Record<FlowKind, string>> = { spending: 'var(--chart-spent)', kept: 'var(--accent)', invested: 'var(--accent)' }

function bandsOf(flows: Flow[], usual: string): Band[] {
  const shown = flows.length > MAX_BANDS ? flows.slice(0, MAX_BANDS - 1) : flows
  const rest = flows.slice(shown.length)
  return [
    ...shown.map((flow) => ({ name: flowName(flow), label: formatRupees(flow.amount), size: chartSize(flow.amount), colour: colours[flow.kind] ?? usual })),
    ...(rest.length > 0 ? [{ name: `${rest.length} more`, label: '', size: rest.reduce((sum, flow) => sum + chartSize(flow.amount), 0), colour: 'var(--control)' }] : []),
  ]
}

export function FlowChart({ flow }: { flow: MoneyFlow }) {
  const from = bandsOf(flow.in, 'var(--chart-earned)')
  const to = bandsOf(flow.out, 'var(--control)')
  const middle = from.length
  const nodes = [...from, { name: 'All money', label: formatRupees(flow.total), size: 0, colour: 'var(--ink)' }, ...to]
  const links = [
    ...from.map((band, index) => ({ source: index, target: middle, value: band.size, stroke: band.colour })),
    ...to.map((band, index) => ({ source: middle, target: middle + 1 + index, value: band.size, stroke: band.colour })),
  ]

  const drawNode: SankeyNodeOptions = ({ x, y, width, height, index }) => {
    const band = nodes[index]
    // Names stand inside the picture: after the bar on the left and in the middle, before it on the right.
    const isRight = index > middle
    return (
      <g>
        <rect x={x} y={y} width={width} height={Math.max(height, 1)} rx={2} fill={band.colour} />
        <text x={isRight ? x - 8 : x + width + 8} y={y + height / 2} dominantBaseline="central" textAnchor={isRight ? 'end' : 'start'} fontSize={13} className={index === middle ? 'max-sm:hidden' : ''} fill="var(--ink)" stroke="var(--page)" strokeWidth={4} strokeLinejoin="round" paintOrder="stroke">
          <tspan fontWeight={600}>{band.name}</tspan>
          <tspan className="max-sm:hidden"> {band.label}</tspan>
        </text>
      </g>
    )
  }

  return (
    <div className="mt-6" style={{ height: Math.max(from.length, to.length) * 32 + 160 }} aria-hidden>
      <ResponsiveContainer>
        <Sankey data={{ nodes, links }} node={drawNode} nodeWidth={10} nodePadding={24} sort={false} margin={{ top: 16, right: 0, bottom: 16, left: 0 }} link={{ strokeOpacity: 0.25 }} />
      </ResponsiveContainer>
    </div>
  )
}
