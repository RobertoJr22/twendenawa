import { useQuery, useQueryClient } from '@tanstack/react-query'
import { createContext, useCallback, useContext, useEffect, useMemo, type ReactNode } from 'react'
import { api, ApiError, EVENTO_SESSAO_TERMINADA, token } from '@/lib/api'
import { desligarTempoReal } from '@/lib/tempo-real'
import type { Recurso, Sessao, Utilizador } from '@/lib/tipos'

interface Auth {
  utilizador: Utilizador | null
  /** A verificar o token guardado (primeiro carregamento). */
  aCarregar: boolean
  entrar: (login: string, password: string) => Promise<Utilizador>
  /** Guarda a sessão devolvida pelo registo. */
  iniciarSessao: (sessao: Sessao) => void
  sair: () => Promise<void>
}

const AuthContext = createContext<Auth | null>(null)

export const CHAVE_EU = ['auth', 'eu'] as const

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()

  const { data: utilizador = null, isPending } = useQuery({
    queryKey: CHAVE_EU,
    queryFn: async () => {
      if (!token.ler()) return null
      try {
        return (await api.get<Recurso<Utilizador>>('/auth/eu')).data
      } catch (erro) {
        // Token expirado ou revogado: simplesmente sem sessão.
        if (erro instanceof ApiError && erro.status === 401) return null
        throw erro
      }
    },
    staleTime: 5 * 60_000,
    retry: false,
  })

  const limpar = useCallback(() => {
    token.apagar()
    desligarTempoReal()
    // Não apaga a própria consulta da sessão (pode estar a decorrer): só a põe a null.
    queryClient.setQueryData(CHAVE_EU, null)
    queryClient.removeQueries({ predicate: (q) => q.queryKey[0] !== CHAVE_EU[0] })
  }, [queryClient])

  // Um 401 em qualquer pedido termina a sessão neste separador.
  useEffect(() => {
    window.addEventListener(EVENTO_SESSAO_TERMINADA, limpar)
    return () => window.removeEventListener(EVENTO_SESSAO_TERMINADA, limpar)
  }, [limpar])

  const iniciarSessao = useCallback(
    (sessao: Sessao) => {
      token.guardar(sessao.token)
      queryClient.setQueryData(CHAVE_EU, sessao.utilizador)
    },
    [queryClient],
  )

  const entrar = useCallback(
    async (login: string, password: string) => {
      const { data } = await api.post<Recurso<Sessao>>('/auth/login', { login, password, dispositivo: 'web' })
      iniciarSessao(data)
      return data.utilizador
    },
    [iniciarSessao],
  )

  const sair = useCallback(async () => {
    try {
      await api.post('/auth/logout')
    } finally {
      limpar()
    }
  }, [limpar])

  const valor = useMemo(
    () => ({ utilizador, aCarregar: isPending, entrar, iniciarSessao, sair }),
    [utilizador, isPending, entrar, iniciarSessao, sair],
  )

  return <AuthContext.Provider value={valor}>{children}</AuthContext.Provider>
}

export function useAuth(): Auth {
  const auth = useContext(AuthContext)
  if (!auth) throw new Error('useAuth fora do AuthProvider')
  return auth
}

/** Para páginas dentro da área autenticada: o utilizador existe sempre. */
export function useUtilizador(): Utilizador {
  const { utilizador } = useAuth()
  if (!utilizador) throw new Error('useUtilizador sem sessão')
  return utilizador
}
