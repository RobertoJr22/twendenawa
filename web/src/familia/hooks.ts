import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { Ausencia, EmbarqueComViagem, EstudanteACargo, Paginado, PainelEstudante, Recurso, TipoAusencia, ViagemDaFamilia } from '@/lib/tipos'

/**
 * De quem se fala: o próprio estudante (/estudante/...) ou um estudante a cargo do
 * encarregado (/encarregado/estudantes/{id}/...). A API é a mesma nos dois casos.
 */
export type Alvo = { tipo: 'estudante' } | { tipo: 'encarregado'; estudanteId: number }

const base = (alvo: Alvo) => (alvo.tipo === 'estudante' ? '/estudante' : `/encarregado/estudantes/${alvo.estudanteId}`)
export const chaveFamilia = (alvo: Alvo, ...partes: (string | number)[]) =>
  ['familia', alvo.tipo === 'estudante' ? 'eu' : alvo.estudanteId, ...partes] as const

export const TIPOS_AUSENCIA: Record<TipoAusencia, string> = { dia_todo: 'O dia todo', ida: 'Só a ida', regresso: 'Só o regresso' }

/** Viagem aberta agora na rota/turno do estudante, com o percurso feito; null se não houver. */
export function useViagemDaFamilia(alvo: Alvo) {
  return useQuery({
    queryKey: chaveFamilia(alvo, 'viagem-actual'),
    queryFn: async () => {
      const r = await api.get<ViagemDaFamilia | { data: null }>(`${base(alvo)}/viagem-actual`, { trajecto: 1 })
      return r.data ? (r as ViagemDaFamilia) : null
    },
    // Enquanto não há viagem não há canal para ouvir: verifica-se de vez em quando se abriu.
    refetchInterval: 60_000,
  })
}

export function useHistoricoDaFamilia(alvo: Alvo, pagina: number) {
  return useQuery({
    queryKey: chaveFamilia(alvo, 'viagens', pagina),
    queryFn: () => api.get<Paginado<EmbarqueComViagem>>(`${base(alvo)}/viagens`, { page: pagina }),
    placeholderData: keepPreviousData,
  })
}

export function useAusencias(alvo: Alvo) {
  return useQuery({
    queryKey: chaveFamilia(alvo, 'ausencias'),
    queryFn: async () => (await api.get<Recurso<Ausencia[]>>(`${base(alvo)}/ausencias`)).data,
  })
}

export function useGerirAusencias(alvo: Alvo) {
  const queryClient = useQueryClient()
  const invalidar = () => queryClient.invalidateQueries({ queryKey: chaveFamilia(alvo) })

  return {
    avisar: useMutation({
      mutationFn: (dados: { dia: string; tipo: TipoAusencia; motivo: string | null }) => api.post<Recurso<Ausencia>>(`${base(alvo)}/ausencias`, dados),
      onSuccess: invalidar,
    }),
    retirar: useMutation({
      mutationFn: (id: number) => api.delete(alvo.tipo === 'estudante' ? `/estudante/ausencias/${id}` : `/encarregado/ausencias/${id}`),
      onSuccess: invalidar,
    }),
  }
}

export function usePainelEstudante() {
  return useQuery({
    queryKey: ['familia', 'eu', 'painel'],
    queryFn: async () => (await api.get<Recurso<PainelEstudante>>('/estudante/painel')).data,
  })
}

export interface NovoEstudante {
  nome: string
  data_nascimento: string
  sexo: string
  endereco: string
  parentesco: string
}

export function useRegistarEstudante() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (dados: NovoEstudante) =>
      api.post<Recurso<EstudanteACargo>>('/encarregado/estudantes', {
        ...dados,
        endereco: dados.endereco || null,
        parentesco: dados.parentesco || null,
      }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['encarregado', 'estudantes'] }),
  })
}
