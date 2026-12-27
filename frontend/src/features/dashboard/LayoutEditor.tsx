import { useState } from 'react'
import { Button } from '../../components/Button'
import { ErrorMessage } from '../../components/Message'
import { widgetTitles, widgetWidths } from '../../widgets/titles'
import { useSaveDashboard, type WidgetPlace, type WidgetSize, type WidgetType } from './data'

const sizes: { size: WidgetSize; label: string }[] = [
  { size: 'small', label: 'One third' },
  { size: 'medium', label: 'Half' },
  { size: 'large', label: 'Full width' },
]

/** Blocks move by dragging, or with their buttons for anyone who uses a keyboard. Nothing is kept until it is saved. */
export function LayoutEditor({ widgets, onClose }: { widgets: WidgetPlace[]; onClose: () => void }) {
  const save = useSaveDashboard()
  const [places, setPlaces] = useState(widgets)
  const [dragged, setDragged] = useState<WidgetType | null>(null)
  const missing = (Object.keys(widgetTitles) as WidgetType[]).filter((type) => !places.some((place) => place.type === type))

  function move(type: WidgetType, to: number) {
    setPlaces((current) => {
      const place = current.find((item) => item.type === type)
      return place ? current.filter((item) => item !== place).toSpliced(to, 0, place) : current
    })
  }

  return (
    <>
      <div className="mt-6 flex flex-wrap items-center justify-between gap-4">
        <p className="text-muted">Drag a block to move it, or use its buttons.</p>
        <div className="flex gap-3">
          <Button look="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button disabled={save.isPending} onClick={() => save.mutate({ widgets: places }, { onSuccess: onClose })}>
            Save layout
          </Button>
        </div>
      </div>
      <ErrorMessage error={save.error} />
      <ul className="mt-4 grid gap-4 md:grid-cols-6">
        {places.map(({ type, size }, index) => (
          <li
            key={type}
            draggable
            onDragStart={(event) => {
              event.dataTransfer.effectAllowed = 'move'
              event.dataTransfer.setData('text/plain', type)
              setDragged(type)
            }}
            onDragEnd={() => setDragged(null)}
            onDragOver={(event) => dragged && event.preventDefault()}
            onDrop={(event) => {
              event.preventDefault()
              if (dragged) move(dragged, index)
            }}
            className={`cursor-grab rounded-lg border border-dashed border-control bg-surface p-4 ${widgetWidths[size]} ${dragged === type ? 'opacity-50' : ''}`}
          >
            <h2 className="font-medium">{widgetTitles[type]}</h2>
            <div className="mt-3 flex flex-wrap items-center gap-2">
              <select
                aria-label={`Size of ${widgetTitles[type]}`}
                value={size}
                onChange={(event) => setPlaces(places.map((place) => (place.type === type ? { type, size: event.target.value as WidgetSize } : place)))}
                className="rounded-md border border-control bg-surface px-2 py-1 text-sm"
              >
                {sizes.map((item) => (
                  <option key={item.size} value={item.size}>
                    {item.label}
                  </option>
                ))}
              </select>
              <Button look="quiet" aria-label={`Move ${widgetTitles[type]} earlier`} disabled={index === 0} onClick={() => move(type, index - 1)}>
                ←
              </Button>
              <Button look="quiet" aria-label={`Move ${widgetTitles[type]} later`} disabled={index === places.length - 1} onClick={() => move(type, index + 1)}>
                →
              </Button>
              <Button look="danger" aria-label={`Remove ${widgetTitles[type]}`} onClick={() => setPlaces(places.filter((place) => place.type !== type))}>
                Remove
              </Button>
            </div>
          </li>
        ))}
      </ul>
      {missing.length > 0 && (
        <div className="mt-6">
          <h2 className="font-medium">Add a block</h2>
          <div className="mt-2 flex flex-wrap gap-2">
            {missing.map((type) => (
              <Button key={type} look="secondary" onClick={() => setPlaces([...places, { type, size: 'medium' }])}>
                + {widgetTitles[type]}
              </Button>
            ))}
          </div>
        </div>
      )}
    </>
  )
}
