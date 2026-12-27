import { useWidget } from '../features/dashboard/data'
import { formatRupees } from '../lib/money'
import type { Period } from '../lib/period'
import { Block } from './Block'

type Free = { amount: string; earned: string; spent: string; invested: string; loans: string; lent: string; still_due: string }

export function FreeToSpendWidget({ title, period }: { title: string; period: Period }) {
  const free = useWidget<Free>('free_to_spend', period)

  return (
    <Block title={title} query={free}>
      {(data) => (
        <>
          <p className="mt-2 text-2xl font-semibold">{formatRupees(data.amount)}</p>
          <dl className="mt-3 text-sm">
            <Row label="Earned" amount={data.earned} />
            <Row label="Less spent" amount={data.spent} />
            <Row label="Less invested" amount={data.invested} />
            {data.loans !== '0.00' && <Row label="Less paid on loans" amount={data.loans} />}
            {data.lent.startsWith('-') && <Row label="Got back or borrowed" amount={data.lent.slice(1)} />}
            {data.lent !== '0.00' && !data.lent.startsWith('-') && <Row label="Less lent or given back" amount={data.lent} />}
            <Row label="Less recurring payments still due" amount={data.still_due} />
          </dl>
        </>
      )}
    </Block>
  )
}

function Row({ label, amount }: { label: string; amount: string }) {
  return (
    <div className="flex justify-between gap-4 border-b border-line py-2">
      <dt>{label}</dt>
      <dd className="tabular-nums">{formatRupees(amount)}</dd>
    </div>
  )
}
