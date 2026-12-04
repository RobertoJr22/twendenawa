import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useCallback, useEffect, useRef, useState } from 'react'
import { api, ApiError } from '@/lib/api'
import type { Atribuicao, Ocorrencia, Recurso, TipoViagem, ViagemComEsperados } from '@/lib/tipos'

export const CHAVE_MOTORISTA = ['motorista'] as const
const CHAVE_ACTUAL = [...CHAVE_MOTORISTA, 'viagem-actual'] as const

export function useAtribuicao() {
  return useQuery({
    queryKey: [...CHAVE_MOTORISTA, 'atribuicao'],
    queryFn: async () => (await api.get<Recurso<Atribuicao | null>>('/motorista/atribuicao')).data,
  })
}

/** A viagem aberta (preparação ou em curso) com os esperados, ou null. */
export function useViagemActual() {
  return useQuery({
    queryKey: CHAVE_ACTUAL,
    queryFn: async () => {
      const r = await api.get<ViagemComEsperados | { data: null }>('/motorista/viagem-actual')
      return r.data ? (r as ViagemComEsperados) : null
    },
  })
}

/**
 * Abrir, iniciar, terminar, cancelar, embarques e ocorrências. As respostas do ciclo trazem a
 * viagem com os esperados, que substitui logo a viagem actual (terminada/cancelada → null).
 */
export function useAccoesViagem(viagemId: number | undefined) {
  const queryClient = useQueryClient()
  const base = `/motorista/viagens/${viagemId}`

  const guardar = (r: ViagemComEsperados) => {
    const activa = r.data.estado === 'preparacao' || r.data.estado === 'em_curso'
    queryClient.setQueryData(CHAVE_ACTUAL, activa ? r : null)
    queryClient.invalidateQueries({ queryKey: [...CHAVE_MOTORISTA, 'viagens'] })
  }
  const recarregar = () => queryClient.invalidateQueries({ queryKey: CHAVE_ACTUAL })

  return {
    abrir: useMutation({ mutationFn: (tipo: TipoViagem) => api.post<ViagemComEsperados>('/motorista/viagens', { tipo }), onSuccess: guardar }),
    ciclo: useMutation({
      mutationFn: (accao: 'iniciar' | 'terminar' | 'cancelar') => api.post<ViagemComEsperados>(`${base}/${accao}`),
      onSuccess: guardar,
    }),
    embarque: useMutation({
      mutationFn: (dados: { estudante_id: number; accao: 'embarcar' | 'desembarcar' | 'ausente' }) => api.post(`${base}/embarques`, dados),
      onSuccess: recarregar,
    }),
    ocorrencia: useMutation({
      mutationFn: (dados: { categoria: Ocorrencia['categoria']; descricao: string }) => api.post<Recurso<Ocorrencia>>(`${base}/ocorrencias`, dados),
      onSuccess: recarregar,
    }),
  }
}

interface Posicao {
  latitude: number
  longitude: number
  velocidade: number | null
  precisao: number | null
  registada_em: string
}

export type EstadoGps = 'desligado' | 'a_pedir' | 'activo' | 'negado' | 'indisponivel'

const INTERVALO_ENVIO_MS = 10_000
const MAXIMO_POR_ENVIO = 50
const MAXIMO_EM_ESPERA = 500
const temGps = typeof navigator !== 'undefined' && 'geolocation' in navigator

/**
 * Envia a posição do telemóvel enquanto `activo` (viagem em curso). As leituras do GPS vão
 * para uma fila que é enviada de 10 em 10 s, em lotes de até 50; se a rede falhar, a fila
 * fica para a próxima tentativa (com limite, para não crescer sem fim).
 */
export function useEnvioGps(viagemId: number | undefined, activo: boolean) {
  const [estado, setEstado] = useState<EstadoGps>('a_pedir')
  const [ultima, setUltima] = useState<Posicao | null>(null)
  const [emEspera, setEmEspera] = useState(0)
  const fila = useRef<Posicao[]>([])
  const aEnviar = useRef(false)

  const enviar = useCallback(async () => {
    if (!viagemId || aEnviar.current || fila.current.length === 0) return
    aEnviar.current = true
    const lote = fila.current.slice(0, MAXIMO_POR_ENVIO)
    try {
      await api.post(`/motorista/viagens/${viagemId}/posicoes`, { posicoes: lote })
      fila.current = fila.current.slice(lote.length)
    } catch (e) {
      // 409/422: a viagem já não aceita posições (ou o lote é inválido) → descarta-se o lote.
      if (e instanceof ApiError && (e.status === 409 || e.status === 422)) fila.current = fila.current.slice(lote.length)
    } finally {
      aEnviar.current = false
      setEmEspera(fila.current.length)
    }
  }, [viagemId])

  useEffect(() => {
    if (!activo || !viagemId || !temGps) return
    const vigia = navigator.geolocation.watchPosition(
      (p) => {
        const posicao: Posicao = {
          latitude: p.coords.latitude,
          longitude: p.coords.longitude,
          velocidade: p.coords.speed === null ? null : Math.round(p.coords.speed * 3.6 * 10) / 10, // m/s → km/h
          precisao: p.coords.accuracy === null ? null : Math.round(p.coords.accuracy),
          registada_em: new Date(p.timestamp).toISOString(),
        }
        fila.current = [...fila.current, posicao].slice(-MAXIMO_EM_ESPERA)
        setEmEspera(fila.current.length)
        setUltima(posicao)
        setEstado('activo')
      },
      (erro) => setEstado(erro.code === erro.PERMISSION_DENIED ? 'negado' : 'indisponivel'),
      { enableHighAccuracy: true, maximumAge: 5_000, timeout: 30_000 },
    )
    const relogio = window.setInterval(enviar, INTERVALO_ENVIO_MS)

    return () => {
      navigator.geolocation.clearWatch(vigia)
      window.clearInterval(relogio)
      void enviar() // o que ficou em fila
    }
  }, [activo, viagemId, enviar])

  return { estado: !activo || !viagemId ? 'desligado' : temGps ? estado : 'indisponivel', ultima, emEspera } as const
}
