import { coin, piles, rupees } from './sample'

/** One coin, lying flat and seen a little from above. The lowest part is its reeded edge. */
function CoinDrawings() {
  return (
    <svg className="absolute size-0" aria-hidden>
      <defs>
        {[
          { id: 'copper', edge: ['#6b2c10', '#c56a38', '#f3b083', '#b4582a', '#5c240c'], face: ['#f7bf97', '#c96d3a'], ring: '#8f451f' },
          { id: 'mint', edge: ['#3c8a6d', '#8fd9ba', '#e6fff4', '#7ccaa9', '#2f755b'], face: ['#eafff6', '#9fe5c7'], ring: '#3f9374' },
        ].map(({ id, edge, face, ring }) => (
          <g key={id}>
            <linearGradient id={`${id}-edge`}>
              {edge.map((colour, index) => (
                <stop key={colour} offset={[0, 0.18, 0.34, 0.68, 1][index]} stopColor={colour} />
              ))}
            </linearGradient>
            <linearGradient id={`${id}-face`} x1="0" y1="0" x2="1" y2="1">
              <stop offset="0.1" stopColor={face[0]} />
              <stop offset="0.9" stopColor={face[1]} />
            </linearGradient>
            <symbol id={`coin-${id}`} viewBox="0 0 200 62" preserveAspectRatio="none" overflow="visible">
              <path d="M0 19v24c0 10.5 44.8 19 100 19s100-8.5 100-19V19Z" fill={`url(#${id}-edge)`} />
              <path d="M0 19v24c0 10.5 44.8 19 100 19s100-8.5 100-19V19Z" fill="url(#coin-reeds)" />
              <ellipse cx="100" cy="19" rx="100" ry="19" fill={`url(#${id}-face)`} />
              <ellipse cx="100" cy="19.5" rx="84" ry="14.5" fill="none" stroke={ring} strokeOpacity="0.55" strokeWidth="2" />
              <text transform="matrix(1 0 0 0.3 100 28)" textAnchor="middle" fontSize="84" fontWeight="700" fill={ring} fillOpacity="0.8">
                ₹
              </text>
            </symbol>
          </g>
        ))}
        <pattern id="coin-reeds" width="5" height="62" patternUnits="userSpaceOnUse">
          <path d="M1 0v62" stroke="#000" strokeOpacity="0.16" strokeWidth="1.5" />
        </pattern>
      </defs>
    </svg>
  )
}

/** Coins are never stacked perfectly. The same small shift every time, so that nothing jumps. */
const shift = (index: number) => ((index * 37) % 7) - 3

function Pile({ count, isLeft }: { count: number; isLeft?: boolean }) {
  return (
    <div className="landing-pile" style={{ '--count': count } as React.CSSProperties}>
      {Array.from({ length: count }, (_, index) => (
        <span key={index} className="landing-loose absolute inset-0" style={{ '--i': index } as React.CSSProperties}>
          <svg data-coin className="landing-coin" style={{ marginLeft: `${shift(index)}%` }} aria-hidden>
            <use href={isLeft ? '#coin-mint' : '#coin-copper'} width="100%" height="100%" />
          </svg>
        </span>
      ))}
    </div>
  )
}

/** The sample month in coins: what was earned, lying where it went. */
export function Piles({ className = '' }: { className?: string }) {
  return (
    <ul className={`landing-piles grid grid-cols-6 items-end gap-x-2 sm:gap-x-6 ${className}`}>
      <CoinDrawings />
      {piles.map((pile) => (
        <li key={pile.name} data-pile className="min-w-0">
          <Pile count={pile.amount / coin} isLeft={pile.isLeft} />
          <p className="mt-3 text-sm leading-tight sm:text-lg">
            {pile.name}
            <span className="block font-semibold tabular-nums sm:text-2xl">{rupees(pile.amount)}</span>
          </p>
        </li>
      ))}
    </ul>
  )
}
