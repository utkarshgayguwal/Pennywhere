import { useId, useLayoutEffect, useRef, type ReactNode } from 'react'
import { Button } from './Button'

type Props = {
  title: ReactNode
  onClose: () => void
  children: ReactNode
  /** A menu has nothing typed in it to lose, so a tap beside it closes it too. */
  isMenu?: boolean
}

/**
 * Mount it to open it. On a phone it stands at the bottom, near the thumb. Escape and the browser's own focus handling
 * come from <dialog>.
 */
export function Dialog({ title, onClose, children, isMenu = false }: Props) {
  const ref = useRef<HTMLDialogElement>(null)
  const titleId = useId()

  // Before the window leaves the page, because closing it then puts the focus back on the button that opened it.
  useLayoutEffect(() => {
    const dialog = ref.current
    dialog?.showModal()
    return () => dialog?.close()
  }, [])

  function closeOutside(x: number, y: number) {
    const box = ref.current?.getBoundingClientRect()
    if (box && (x < box.left || x > box.right || y < box.top || y > box.bottom)) onClose()
  }

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      onClick={isMenu ? (event) => event.target === event.currentTarget && closeOutside(event.clientX, event.clientY) : undefined}
      className={`m-auto max-h-[calc(100dvh-3rem)] w-full overflow-y-auto overscroll-contain rounded-lg border border-line bg-surface p-6 text-ink max-sm:mb-0 max-sm:max-w-none max-sm:rounded-b-none max-sm:p-4 max-sm:pb-[max(1rem,env(safe-area-inset-bottom))] ${isMenu ? 'mb-0 max-w-2xl rounded-b-none' : 'max-w-md'}`}
    >
      <div className="mb-5 flex items-start justify-between gap-4">
        <h2 id={titleId} className="min-w-0 text-lg font-semibold break-words">
          {title}
        </h2>
        {isMenu && (
          <Button look="quiet" className="-my-1" onClick={onClose}>
            Close
          </Button>
        )}
      </div>
      {children}
    </dialog>
  )
}
