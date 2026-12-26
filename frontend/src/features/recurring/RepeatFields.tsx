import { SelectField } from '../../components/Field'
import { frequencyNames, kindNames, type Frequency, type Kind } from './data'

/** What a user can say about a recurring payment. Without a kind, the app goes by the category. */
export function RepeatFields({ kind, frequency }: { kind?: Kind; frequency: Frequency }) {
  return (
    <>
      <SelectField label="How often" name="frequency" defaultValue={frequency}>
        {Object.entries(frequencyNames).map(([value, name]) => (
          <option key={value} value={value}>
            {name}
          </option>
        ))}
      </SelectField>
      {kind && (
        <SelectField label="Kind" name="kind" defaultValue={kind}>
          {Object.entries(kindNames).map(([value, name]) => (
            <option key={value} value={value}>
              {name}
            </option>
          ))}
        </SelectField>
      )}
    </>
  )
}
