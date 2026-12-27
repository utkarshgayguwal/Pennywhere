import { formatRupees } from '../../lib/money'
import { monthName } from '../../lib/period'
import type { MonthRow } from './data'

/** Amounts by month. An amount that may not be shown is null. */
export function MonthTable({ heading, months, rows, last }: { heading: string; months: string[]; rows: MonthRow[]; last?: MonthRow }) {
  const amount = 'py-2 pl-4 text-right tabular-nums whitespace-nowrap'
  const first = 'sticky left-0 w-32 min-w-32 bg-page py-2 pr-4 break-words sm:w-48 sm:min-w-48'
  const cells = (row: MonthRow) => (
    <>
      <th scope="row" className={`${first} font-medium`}>
        {row.name}
      </th>
      {row.amounts.map((text, index) => (
        <td key={months[index]} className={amount}>
          {text === null || text === '0.00' ? <span className="text-muted">–</span> : formatRupees(text)}
        </td>
      ))}
      <td className={`${amount} font-semibold`}>{formatRupees(row.total)}</td>
    </>
  )

  return (
    <div className="overflow-x-auto overscroll-x-contain">
      <table className="w-full text-left text-sm">
        <thead className="text-muted">
          <tr className="border-b border-line">
            <th className={`${first} font-medium`}>{heading}</th>
            {months.map((month) => (
              <th key={month} className={`${amount} font-medium`}>
                {monthName(month)}
              </th>
            ))}
            <th className={`${amount} font-medium`}>Total</th>
          </tr>
        </thead>
        <tbody>
          {rows.map((row) => (
            <tr key={row.name} className="border-b border-line">
              {cells(row)}
            </tr>
          ))}
        </tbody>
        {last && (
          <tfoot>
            <tr className="font-semibold">{cells(last)}</tr>
          </tfoot>
        )}
      </table>
    </div>
  )
}
