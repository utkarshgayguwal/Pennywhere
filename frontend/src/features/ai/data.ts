import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type AiConnection = {
  id: number
  name: string
  created_at: string
  expires_at: string
  last_used_at: string | null
}

/** The token is in this answer only. The server keeps just a hash of it. */
export type NewConnection = { connection: AiConnection; token: string; url: string }

const key = ['ai-connections']

export const useAiConnections = () => useQuery({ queryKey: key, queryFn: () => api<AiConnection[]>('GET', '/ai-connections') })

export function useConnectAi() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (values: { name: string; password: string }) => api<NewConnection>('POST', '/ai-connections', values),
    onSuccess: () => client.invalidateQueries({ queryKey: key }),
  })
}

export function useDisconnectAi() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (id: number) => api<void>('DELETE', `/ai-connections/${id}`),
    onSuccess: () => client.invalidateQueries({ queryKey: key }),
  })
}

/** The content of pennywhere.json. It is not called .mcp.json, so that only the command below connects Pennywhere. */
export function claudeCodeSettings({ url, token }: Pick<NewConnection, 'url' | 'token'>): string {
  return JSON.stringify({ mcpServers: { pennywhere: { type: 'http', url, headers: { Authorization: `Bearer ${token}` } } } }, null, 2)
}

/**
 * Claude Code can also run commands and read files, which would go around the limits of the token. `--tools ""` switches
 * all of that off, and `--strict-mcp-config` leaves out every other connected server.
 */
export const claudeCodeCommand = 'claude --tools "" --strict-mcp-config --mcp-config pennywhere.json --allowedTools "mcp__pennywhere"'
