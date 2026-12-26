import { useEffect, useId, useRef, type ReactNode } from 'react'

/** Mount it to open it. Escape and the browser's own focus handling come from <dialog>. */
export function Dialog({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
  const ref = useRef<HTMLDialogElement>(null)
  const titleId = useId()

  useEffect(() => {
    const dialog = ref.current
    dialog?.showModal()
    return () => dialog?.close()
  }, [])

  return (
    <dialog
      ref={ref}
      aria-labelledby={titleId}
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      className="m-auto w-full max-w-md rounded-lg border border-line bg-surface p-6 text-ink"
    >
      <h2 id={titleId} className="mb-5 text-lg font-semibold">
        {title}
      </h2>
      {children}
    </dialog>
  )
}
