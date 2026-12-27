import { useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'

export type Choice = { id: number; parent_id: number | null; name: string; group: 'expense' | 'income' | 'investment' | 'moved' | 'person'; is_system: boolean }

export const useCategoryChoices = () =>
  useQuery({ queryKey: ['categories', 'choices'], queryFn: () => api<Choice[]>('GET', '/category-choices') })
