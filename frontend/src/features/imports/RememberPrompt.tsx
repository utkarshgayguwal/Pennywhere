import { Button } from '../../components/Button'

type Props = { category: string; merchant: string; disabled: boolean; onAlways: () => void; onOnce: () => void }

/** Asked for people, because the same friend can receive rent and a dinner share. */
export function RememberPrompt({ category, merchant, disabled, onAlways, onOnce }: Props) {
  return (
    <div role="status" className="mt-2">
      <p className="break-words">
        Always use {category} for {merchant}?
      </p>
      <div className="mt-2 flex flex-wrap gap-2">
        <Button look="secondary" disabled={disabled} onClick={onAlways}>
          Always
        </Button>
        <Button look="secondary" disabled={disabled} onClick={onOnce}>
          Just this one
        </Button>
      </div>
    </div>
  )
}
