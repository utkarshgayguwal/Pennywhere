import { openCodeSettings } from './data'

test('the settings for opencode allow Pennywhere and nothing else', () => {
  const settings = JSON.parse(openCodeSettings({ url: 'http://localhost:8000/mcp', token: '1|abc' }))

  // The last rule that fits wins, so the order matters.
  expect(Object.entries(settings.permission)).toEqual([
    ['*', 'deny'],
    ['pennywhere_*', 'allow'],
  ])
  expect(settings.mcp.pennywhere).toMatchObject({ url: 'http://localhost:8000/mcp', headers: { Authorization: 'Bearer 1|abc' } })
})
