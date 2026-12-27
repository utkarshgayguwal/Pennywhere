import { Button } from '../../components/Button'
import { TextField } from '../../components/Field'
import { ErrorMessage } from '../../components/Message'
import { fieldError } from '../../lib/api'
import { cleanAmount, formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import { useExtraPlan, type ExtraPlan, type Loan, type PayBack } from './data'
import { savingText } from './words'

/** What changes when more than the EMI is paid. */
export function ExtraPlanner({ loan }: { loan: Loan }) {
  const extra = useExtraPlan(loan.id)
  const plan = extra.data

  return (
    <div className="mt-4 rounded-lg border border-line bg-surface p-5">
      <form
        className="flex flex-wrap items-end gap-4"
        onSubmit={(event) => {
          event.preventDefault()
          const form = new FormData(event.currentTarget)
          const amount = (name: string) => cleanAmount(String(form.get(name))) || null
          extra.mutate({ extra: amount('extra'), once: amount('once') })
        }}
      >
        <TextField label="Extra with every EMI (₹)" name="extra" inputMode="decimal" autoComplete="off" error={fieldError(extra.error, 'extra')} />
        <TextField label="One payment now (₹)" name="once" inputMode="decimal" autoComplete="off" error={fieldError(extra.error, 'once')} />
        <Button type="submit" disabled={extra.isPending}>
          Work it out
        </Button>
      </form>
      <ErrorMessage error={extra.error} />
      <div aria-live="polite">{plan && <p className="mt-5 font-medium">{savingText(plan)}</p>}</div>
      <Years now={loan.plan} plan={plan} />
      <p className="mt-4 text-sm text-muted">
        This keeps your EMI the same and ends the loan sooner. Tell your bank that you want it this way, because some lower the EMI instead. Ask about a fee for paying early too: it is not counted here.
      </p>
    </div>
  )
}

function Years({ now, plan }: { now: PayBack; plan: ExtraPlan | undefined }) {
  const withExtra = new Map(plan?.years.map((year) => [year.year, year]))
  const cell = 'py-2 text-right'

  return (
    <div className="mt-5 overflow-x-auto overscroll-x-contain">
      <table className={`w-full table-fixed text-left text-sm tabular-nums ${plan ? 'min-w-xl' : ''}`}>
        <thead>
          <tr className="border-b border-control">
            <th className="py-2 font-medium">Year</th>
            <th className={`${cell} font-medium`}>Interest</th>
            {plan && <th className={`${cell} font-medium`}>With extra</th>}
            <th className={`${cell} font-medium`}>Still owed at the end</th>
            {plan && <th className={`${cell} font-medium`}>With extra</th>}
          </tr>
        </thead>
        <tbody>
          {now.years.map((year) => (
            <tr key={year.year} className="border-b border-line">
              <th className="py-2 font-normal">{year.year}</th>
              <td className={cell}>{formatRupees(year.interest)}</td>
              {plan && <td className={cell}>{formatRupees(withExtra.get(year.year)?.interest ?? '0.00')}</td>}
              <td className={cell}>{formatRupees(year.owed)}</td>
              {plan && <td className={cell}>{formatRupees(withExtra.get(year.year)?.owed ?? '0.00')}</td>}
            </tr>
          ))}
        </tbody>
        <tfoot>
          <tr className="font-medium">
            <th className="py-2 font-medium">Altogether</th>
            <td className={cell}>{formatRupees(now.interest)}</td>
            {plan && <td className={cell}>{formatRupees(plan.interest)}</td>}
            <td className={cell}>{ending(now)}</td>
            {plan && <td className={cell}>{ending(plan)}</td>}
          </tr>
        </tfoot>
      </table>
    </div>
  )
}

const ending = ({ end }: PayBack) => (end === null ? 'Ends today' : `Ends ${monthName(end)}`)
