import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { toast } from 'sonner'
import { api } from '@/lib/api'
import { tempoReal } from '@/lib/tempo-real'
import type { ListaNotificacoes } from '@/lib/tipos'

const CHAVE = ['notificacoes'] as const

export function useNotificacoes(pagina: number, soNaoLidas = false) {
  return useQuery({
    queryKey: [...CHAVE, 'lista', pagina, soNaoLidas],
    queryFn: () => api.get<ListaNotificacoes>('/notificacoes', { page: pagina, nao_lidas: soNaoLidas || undefined }),
    placeholderData: (anterior) => anterior,
  })
}

/** Contador e as últimas por ler, para o sino do cabeçalho. */
export function useResumoNotificacoes() {
  return useQuery({
    queryKey: [...CHAVE, 'resumo'],
    queryFn: () => api.get<ListaNotificacoes>('/notificacoes', { nao_lidas: true, por_pagina: 5 }),
    refetchInterval: 120_000, // rede de segurança se o tempo real falhar
  })
}

export function useMarcarLida() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (id: string) => api.post(`/notificacoes/${id}/lida`),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: CHAVE }),
  })
}

export function useMarcarTodasLidas() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: () => api.post('/notificacoes/lidas'),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: CHAVE }),
  })
}

interface NotificacaoEmDirecto {
  id: string
  type: string
  mensagem?: string
}

/** Ouve o canal privado do utilizador: mostra um aviso e actualiza as listas. */
export function useNotificacoesEmDirecto(utilizadorId: number) {
  const queryClient = useQueryClient()

  useEffect(() => {
    const echo = tempoReal()
    if (!echo) return

    const canal = `App.Models.User.${utilizadorId}`
    echo.private(canal).notification((n: NotificacaoEmDirecto) => {
      if (n.mensagem) toast(n.mensagem)
      queryClient.invalidateQueries({ queryKey: CHAVE })
      // Embarques e avisos de chegada mudam o que a família está a ver.
      queryClient.invalidateQueries({ queryKey: ['familia'] })
      // Uma ligação aceite muda o perfil (ex.: escola do motorista) e as listas das sub-fases seguintes.
      if (n.type === 'ligacao') queryClient.invalidateQueries({ queryKey: ['ligacoes'] })
    })

    return () => echo.leave(canal)
  }, [utilizadorId, queryClient])
}
