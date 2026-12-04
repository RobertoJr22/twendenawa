import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'
import { CHAVE_CATALOGO } from '@/lib/catalogo'
import type { Escola, Paginado, Papel, Recurso, Utilizador } from '@/lib/tipos'

type Parametros = Record<string, string | number | boolean | null | undefined>

const CHAVE_ESCOLAS = ['admin', 'escolas'] as const
const CHAVE_UTILIZADORES = ['admin', 'utilizadores'] as const

/** Valor "sem filtro" dos selects das listas. */
export const TODOS = 'todos'

/** Valor do filtro de estado → parâmetro `ativo` da API. */
export const filtroAtivo = (estado: string) => (estado === TODOS ? undefined : estado === 'activos')

/** Rótulos dos papéis, pela ordem em que aparecem nos filtros. */
export const PAPEIS: Record<Papel, string> = {
  admin: 'Administrador',
  gestor_escola: 'Gestor de escola',
  motorista: 'Motorista',
  estudante: 'Estudante',
  encarregado: 'Encarregado',
}

/* ---------- Escolas ---------- */

export function useEscolasAdmin(parametros: Parametros) {
  return useQuery({
    queryKey: [...CHAVE_ESCOLAS, parametros],
    queryFn: () => api.get<Paginado<Escola>>('/admin/escolas', parametros),
    placeholderData: keepPreviousData,
  })
}

export interface DadosEscola {
  nome: string
  nif: string | null
  email: string | null
  telefone: string
  morada: string | null
  bairro_id?: number
}

export interface DadosGestor {
  nome: string
  email: string
  password: string
  telefone?: string
  cargo?: string
}

export function useGerirEscolas() {
  const queryClient = useQueryClient()
  const invalidar = () => queryClient.invalidateQueries({ queryKey: CHAVE_ESCOLAS })

  const criar = useMutation({
    mutationFn: (dados: DadosEscola & { gestor: DadosGestor }) => api.post<Recurso<Escola>>('/admin/escolas', dados),
    onSuccess: invalidar,
  })
  /** PATCH /escolas/{id}: o mesmo endpoint que o gestor usa para a sua escola. */
  const editar = useMutation({
    mutationFn: ({ id, dados }: { id: number; dados: DadosEscola }) => api.patch<Recurso<Escola>>(`/escolas/${id}`, dados),
    onSuccess: invalidar,
  })
  const alterarEstado = useMutation({
    mutationFn: ({ id, ativo }: { id: number; ativo: boolean }) => api.post<Recurso<Escola>>(`/admin/escolas/${id}/${ativo ? 'activar' : 'desactivar'}`),
    onSuccess: () => {
      invalidar()
      // Os gestores da escola mudam de estado com ela.
      queryClient.invalidateQueries({ queryKey: CHAVE_UTILIZADORES })
    },
  })

  return { criar, editar, alterarEstado }
}

/* ---------- Utilizadores ---------- */

export function useUtilizadoresAdmin(parametros: Parametros) {
  return useQuery({
    queryKey: [...CHAVE_UTILIZADORES, parametros],
    queryFn: () => api.get<Paginado<Utilizador>>('/admin/utilizadores', parametros),
    placeholderData: keepPreviousData,
  })
}

export function useEstadoUtilizador() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, ativo }: { id: number; ativo: boolean }) => api.patch<Recurso<Utilizador>>(`/admin/utilizadores/${id}/estado`, { ativo }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: CHAVE_UTILIZADORES }),
  })
}

/* ---------- Catálogo ---------- */

export type TipoCatalogo = 'municipios' | 'distritos' | 'bairros' | 'marcas' | 'modelos'

/** Criar, renomear e apagar itens de um catálogo; a lista vem do catálogo público, que é invalidado. */
export function useGerirCatalogo(tipo: TipoCatalogo) {
  const queryClient = useQueryClient()
  const invalidar = () => queryClient.invalidateQueries({ queryKey: CHAVE_CATALOGO })

  const criar = useMutation({ mutationFn: (dados: Record<string, string | number>) => api.post(`/admin/catalogo/${tipo}`, dados), onSuccess: invalidar })
  const renomear = useMutation({
    mutationFn: ({ id, nome }: { id: number; nome: string }) => api.patch(`/admin/catalogo/${tipo}/${id}`, { nome }),
    onSuccess: invalidar,
  })
  const apagar = useMutation({ mutationFn: (id: number) => api.delete(`/admin/catalogo/${tipo}/${id}`), onSuccess: invalidar })

  return { criar, renomear, apagar }
}
