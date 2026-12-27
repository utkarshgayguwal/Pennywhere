import { ApiError } from '../../lib/api'
import { deviceName, passkeyProblem } from './data'

test('a new passkey is named after the device', () => {
  expect(deviceName('Mozilla/5.0 (Linux; Android 16; Pixel 9)')).toBe('Android phone')
  expect(deviceName('Mozilla/5.0 (X11; Linux x86_64)')).toBe('Linux computer')
  expect(deviceName('Mozilla/5.0 (iPhone; CPU iPhone OS 19_0 like Mac OS X)')).toBe('iPhone')
  expect(deviceName('something else')).toBe('This device')
})

test('a problem is explained in plain words', () => {
  expect(passkeyProblem(null)).toBeNull()
  expect(passkeyProblem(Object.assign(new Error('x'), { name: 'NotAllowedError' }))).toContain('cancelled')
  expect(passkeyProblem(new ApiError(422, 'Check the fields.', { credential: ['This account is suspended.'] }))).toBe('This account is suspended.')
  expect(passkeyProblem(new ApiError(429, 'Too many attempts.'))).toBe('Too many attempts.')
  // Shown beside the password field instead.
  expect(passkeyProblem(new ApiError(422, 'Check the fields.', { password: ['The password is wrong.'] }))).toBeNull()
})
