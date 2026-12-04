import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useUtilizador } from '@/auth/AuthProvider'
import { api } from '@/lib/api'
import type { Recurso } from '@/lib/tipos'

type Parametros = Record<string, string | number | boolean | null | undefined>

/** A escola do gestor com sessão (as rotas /escola/... só abrem para gestores). */
export function useEscolaId(): number {
  const { escola } = useUtilizador()
  if (!escola) throw new Error('Gestor sem escola')
  return escola.id
}

/** Chave das consultas de um recurso da escola: ['escola', id, ...partes]. */
export const chaveEscola = (escolaId: number, ...partes: (string | number)[]) => ['escola', escolaId, ...partes] as const

/** GET /escolas/{id}/{caminho} → data. */
export function useDaEscola<T>(caminho: string, parametros?: Parametros, opcoes: { activo?: boolean } = {}) {
  const escolaId = useEscolaId()
  const partes = caminho.split('/').filter(Boolean)
  return useQuery({
    queryKey: [...chaveEscola(escolaId, ...partes), parametros ?? {}],
    queryFn: async () => (await api.get<Recurso<T>>(`/escolas/${escolaId}/${caminho}`, parametros)).data,
    enabled: opcoes.activo ?? true,
  })
}

/**
 * Criar, editar e apagar num recurso da escola. Depois de qualquer alteração invalida tudo
 * o que é da escola (listas, painel, selects), porque os recursos dependem uns dos outros.
 */
export function useGravarNaEscola<T = unknown>(caminho: string) {
  const escolaId = useEscolaId()
  const queryClient = useQueryClient()
  const base = `/escolas/${escolaId}/${caminho}`
  const invalidar = () => queryClient.invalidateQueries({ queryKey: chaveEscola(escolaId) })

  const criar = useMutation({ mutationFn: (dados: object) => api.post<Recurso<T>>(base, dados), onSuccess: invalidar })
  const editar = useMutation({
    mutationFn: ({ id, dados }: { id: number; dados: object }) => api.patch<Recurso<T>>(`${base}/${id}`, dados),
    onSuccess: invalidar,
  })
  const apagar = useMutation({ mutationFn: (id: number) => api.delete(`${base}/${id}`), onSuccess: invalidar })
  /** POST {base}/{id}/{accao} (ex.: atribuicoes/5/terminar). */
  const accao = useMutation({
    mutationFn: ({ id, accao: a, dados }: { id?: number; accao: string; dados?: object }) =>
      api.post<Recurso<T>>(id ? `${base}/${id}/${a}` : `${base}/${a}`, dados),
    onSuccess: invalidar,
  })

  return { criar, editar, apagar, accao }
}
