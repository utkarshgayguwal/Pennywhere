import { useState } from 'react'
import { Link } from 'react-router'
import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts'
import { Button } from '../components/Button'
import { useWidget } from '../features/dashboard/data'
import { chartSize, formatRupees } from '../lib/money'
import type { Period } from '../lib/period'
import { Block } from './Block'

type Category = {
  id: number
  name: string
  colour: string | null
  amount: string
  share: string | null
  parts: { id: number; name: string; amount: string }[]
}

type Slice = { name: string; size: number; label: string; colour: string; category?: Category }

/** More slices than this are too thin to tell apart, so the rest share one grey slice. The list names them all. */
const MAX_SLICES = 5
const GREY = 'var(--control)'

const paint = (colour: string | null) => (colour ? `color-mix(in oklab, ${colour}, white var(--chart-lift))` : GREY)

export function CategoriesWidget({ title, period }: { title: string; period: Period }) {
  const spending = useWidget<{ total: string; categories: Category[] }>('categories', period)
  const [openId, setOpenId] = useState<number | null>(null)

  return (
    <Block title={title} query={spending}>
      {({ total, categories }) => {
        const open = categories.find((category) => category.id === openId)
        if (categories.length === 0) return <p className="mt-2">Nothing was spent in this period. Use the ← button above to see an earlier one.</p>
        if (open) return <Parts category={open} period={period} onBack={() => setOpenId(null)} />

        return (
          <div className="mt-3 flex flex-wrap items-start gap-x-6 gap-y-4">
            <Donut total={total} categories={categories} onOpen={setOpenId} />
            <ul className="min-w-56 flex-1 text-sm">
              {categories.map((category, index) => (
                <li key={category.id} className="border-b border-line">
                  <button type="button" className="flex w-full items-center gap-2 py-2 text-left hover:bg-selected" onClick={() => setOpenId(category.id)}>
                    <span className="size-3 shrink-0 rounded-sm" style={{ background: index < MAX_SLICES ? paint(category.colour) : GREY }} />
                    <span className="min-w-0 flex-1 break-words">{category.name}</span>
                    <span className="tabular-nums">{formatRupees(category.amount)}</span>
                    <span className="w-12 text-right text-muted tabular-nums">{category.share && `${category.share}%`}</span>
                  </button>
                </li>
              ))}
            </ul>
          </div>
        )
      }}
    </Block>
  )
}

type DonutProps = { total: string; categories: Category[]; onOpen: (id: number) => void }

function Donut({ total, categories, onOpen }: DonutProps) {
  const shown = categories.filter((category) => category.share !== null)
  const top = shown.slice(0, MAX_SLICES)
  const rest = shown.slice(MAX_SLICES)
  const slices: Slice[] = [
    ...top.map((category) => ({ name: category.name, size: chartSize(category.amount), label: formatRupees(category.amount), colour: paint(category.colour), category })),
    ...(rest.length > 0
      ? [{ name: 'Other', size: rest.reduce((sum, category) => sum + chartSize(category.amount), 0), label: `${rest.length} more categories`, colour: GREY }]
      : []),
  ]

  return (
    <div className="relative size-48 shrink-0" aria-hidden>
      <ResponsiveContainer>
        <PieChart accessibilityLayer={false}>
          <Pie
            data={slices}
            dataKey="size"
            nameKey="name"
            innerRadius="66%"
            outerRadius="100%"
            startAngle={90}
            endAngle={-270}
            stroke="var(--surface)"
            strokeWidth={2}
            isAnimationActive={false}
            onClick={(_, index) => {
              const category = slices[index]?.category
              if (category) onOpen(category.id)
            }}
          >
            {slices.map((slice) => (
              <Cell key={slice.name} fill={slice.colour} className={slice.category ? 'cursor-pointer' : ''} />
            ))}
          </Pie>
          <Tooltip
            wrapperStyle={{ zIndex: 1 }}
            content={({ active, payload }) => {
              const slice = payload?.[0]?.payload as Slice | undefined
              return active && slice ? (
                <div className="rounded-md border border-line bg-surface px-3 py-2 text-sm whitespace-nowrap">
                  <p className="font-medium">{slice.name}</p>
                  <p className="tabular-nums">{slice.label}</p>
                </div>
              ) : null
            }}
          />
        </PieChart>
      </ResponsiveContainer>
      <p className="pointer-events-none absolute inset-0 grid place-content-center text-center text-sm font-semibold">{formatRupees(total)}</p>
    </div>
  )
}

function Parts({ category, period, onBack }: { category: Category; period: Period; onBack: () => void }) {
  const link = (id: number) => `/transactions?${new URLSearchParams({ category_id: String(id), ...period })}`

  return (
    <div className="mt-3 text-sm">
      <div className="flex items-center justify-between gap-4">
        <p className="text-base font-semibold">
          {category.name} {formatRupees(category.amount)}
        </p>
        <Button look="quiet" onClick={onBack}>
          Back to all
        </Button>
      </div>
      <ul className="mt-2">
        {category.parts.map((part) => (
          <li key={part.id} className="flex justify-between gap-4 border-b border-line py-2">
            {/* The parent's own link would also list its sub-categories, so it has none here. */}
            {part.id === category.id && category.parts.length > 1 ? (
              <span>{part.name}, without a sub-category</span>
            ) : (
              <Link to={link(part.id)} className="underline underline-offset-4">
                {part.name}
              </Link>
            )}
            <span className="tabular-nums">{formatRupees(part.amount)}</span>
          </li>
        ))}
      </ul>
      <Link to={link(category.id)} className="mt-3 inline-block font-medium text-accent underline underline-offset-4">
        See all its transactions
      </Link>
    </div>
  )
}
