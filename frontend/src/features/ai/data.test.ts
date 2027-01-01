import { claudeCodeCommand, claudeCodeSettings } from './data'

test('the settings for Claude Code hold the address and the token', () => {
  expect(JSON.parse(claudeCodeSettings({ url: 'http://localhost:8000/mcp', token: '1|abc' }))).toEqual({
    mcpServers: { pennywhere: { type: 'http', url: 'http://localhost:8000/mcp', headers: { Authorization: 'Bearer 1|abc' } } },
  })
})

test('the command for Claude Code allows Pennywhere and nothing else', () => {
  expect(claudeCodeCommand).toContain('--tools ""')
  expect(claudeCodeCommand).toContain('--strict-mcp-config')
  expect(claudeCodeCommand).toContain('--allowedTools "mcp__pennywhere"')
})
