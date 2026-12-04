import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { ItemCatalogo, Recurso } from '@/lib/tipos'

/** Raiz das chaves dos catálogos: o admin invalida-a quando muda um item. */
export const CHAVE_CATALOGO = ['catalogo'] as const

/** GET /catalogo/{caminho} (público). `null` desliga a consulta (ex.: ainda sem município escolhido). */
export function useCatalogo(caminho: string | null) {
  return useQuery({
    queryKey: [...CHAVE_CATALOGO, caminho],
    queryFn: async () => (await api.get<Recurso<ItemCatalogo[]>>(`/catalogo/${caminho}`)).data,
    enabled: !!caminho,
    staleTime: 10 * 60_000,
  })
}
