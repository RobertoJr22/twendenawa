import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { CHAVE_EU } from '@/auth/AuthProvider'
import { api } from '@/lib/api'
import type {
  AccaoLigacao,
  EscolaResumo,
  EstadoLigacao,
  EstudanteACargo,
  Ligacao,
  Papel,
  Paragem,
  Recurso,
  Rota,
  TipoLigacao,
  Turno,
  UtilizadorPublico,
} from '@/lib/tipos'

export const CHAVE_LIGACOES = ['ligacoes'] as const

export interface FiltroLigacoes {
  direcao?: 'recebidos' | 'enviados'
  estado?: EstadoLigacao
  tipo?: TipoLigacao
}

export function useLigacoes(filtro: FiltroLigacoes) {
  return useQuery({
    queryKey: [...CHAVE_LIGACOES, filtro],
    queryFn: async () => (await api.get<Recurso<Ligacao[]>>('/ligacoes', { ...filtro })).data,
  })
}

/** Número de pedidos à espera de resposta (para o separador "Recebidos"). */
export function usePedidosRecebidos() {
  return useLigacoes({ direcao: 'recebidos' })
}

export interface DadosTransporte {
  rota_id?: number | null
  paragem_id?: number | null
  turno_id?: number | null
}

export function useAccaoLigacao() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ ligacao, accao, dados }: { ligacao: Ligacao; accao: AccaoLigacao; dados?: DadosTransporte }) =>
      api.post<Recurso<Ligacao>>(`/ligacoes/${ligacao.tipo}/${ligacao.id}/${accao}`, dados ?? {}),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: CHAVE_LIGACOES })
      // Aceitar/terminar muda o perfil (ex.: a escola do motorista) e as listas do encarregado.
      queryClient.invalidateQueries({ queryKey: CHAVE_EU })
      queryClient.invalidateQueries({ queryKey: ['encarregado'] })
    },
  })
}

export interface NovoPedido extends DadosTransporte {
  tipo: TipoLigacao
  username?: string
  escola_id?: number
  parentesco?: string
}

export function usePedirLigacao() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (pedido: NovoPedido) => api.post<Recurso<Ligacao>>('/ligacoes', pedido),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: CHAVE_LIGACOES }),
  })
}

/** Valor que só muda depois de `ms` sem alterações (para pesquisar enquanto se escreve). */
export function useAdiado<T>(valor: T, ms = 300): T {
  const [adiado, setAdiado] = useState(valor)
  useEffect(() => {
    const t = setTimeout(() => setAdiado(valor), ms)
    return () => clearTimeout(t)
  }, [valor, ms])
  return adiado
}

export function usePesquisaUtilizadores(termo: string, papel?: Extract<Papel, 'motorista' | 'estudante' | 'encarregado'>) {
  const limpo = useAdiado(termo.trim().replace(/^@/, ''))
  return useQuery({
    queryKey: ['pesquisa', 'utilizadores', limpo, papel],
    queryFn: async () => (await api.get<Recurso<UtilizadorPublico[]>>('/pesquisa/utilizadores', { username: limpo, papel })).data,
    enabled: limpo.length >= 3,
    placeholderData: keepPreviousData,
  })
}

export function usePesquisaEscolas(termo: string) {
  const limpo = useAdiado(termo.trim())
  return useQuery({
    queryKey: ['pesquisa', 'escolas', limpo],
    queryFn: async () => (await api.get<Recurso<EscolaResumo[]>>('/pesquisa/escolas', { nome: limpo })).data,
    enabled: limpo.length >= 3,
    placeholderData: keepPreviousData,
  })
}

export function useEstudantesACargo(activo = true) {
  return useQuery({
    queryKey: ['encarregado', 'estudantes'],
    queryFn: async () => (await api.get<Recurso<EstudanteACargo[]>>('/encarregado/estudantes')).data,
    enabled: activo,
  })
}

/** Rotas, paragens e turnos da escola, para escolher o transporte de uma matrícula. */
export function useRotasDaEscola(escolaId: number | undefined) {
  return useQuery({
    queryKey: ['escola', escolaId, 'rotas'],
    queryFn: async () => (await api.get<Recurso<Rota[]>>(`/escolas/${escolaId}/rotas`, { ativo: true })).data,
    enabled: !!escolaId,
  })
}

export function useParagensDaRota(escolaId: number | undefined, rotaId: number | null | undefined) {
  return useQuery({
    queryKey: ['escola', escolaId, 'rotas', rotaId, 'paragens'],
    queryFn: async () => (await api.get<Recurso<Paragem[]>>(`/escolas/${escolaId}/rotas/${rotaId}/paragens`)).data,
    enabled: !!escolaId && !!rotaId,
  })
}

export function useTurnosDaEscola(escolaId: number | undefined) {
  return useQuery({
    queryKey: ['escola', escolaId, 'turnos'],
    queryFn: async () => (await api.get<Recurso<Turno[]>>(`/escolas/${escolaId}/turnos`)).data,
    enabled: !!escolaId,
  })
}
