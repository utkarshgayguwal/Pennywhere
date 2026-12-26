import { QueryClient } from '@tanstack/react-query'
import { endSession, userKey } from './session'

test('ending a session keeps none of the user’s data', () => {
  const client = new QueryClient()
  client.setQueryData(userKey, { id: 1 })
  client.setQueryData(['bank-accounts'], [{ id: 1 }])

  endSession(client)

  expect(client.getQueryData(userKey)).toBeNull()
  expect(client.getQueryData(['bank-accounts'])).toBeUndefined()
})
