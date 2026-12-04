import { useEffect, useRef } from 'react'
import { tempoReal } from '@/lib/tempo-real'

export interface EventoPosicao {
  viagem_id: number
  latitude: number
  longitude: number
  velocidade: number | null
  registada_em: string
}

export interface EventoEstado {
  viagem_id: number
  tipo: 'ida' | 'regresso'
  estado: 'preparacao' | 'em_curso' | 'concluida' | 'cancelada'
  iniciada_em: string | null
  terminada_em: string | null
}

export interface EventoEmbarque {
  viagem_id: number
  estudante_id: number
  evento: 'embarcou' | 'desembarcou' | 'ausente'
  embarcou_em: string | null
  desembarcou_em: string | null
}

interface Ouvintes {
  posicao?: (e: EventoPosicao) => void
  estado?: (e: EventoEstado) => void
  embarque?: (e: EventoEmbarque) => void
}

/**
 * Escuta um canal privado (viagem.{id} ou escola.{id}). Os ouvintes podem mudar a cada
 * render sem voltar a subscrever: guarda-se sempre a versão mais recente.
 */
export function useCanal(canal: string | null, ouvintes: Ouvintes) {
  const actuais = useRef(ouvintes)
  useEffect(() => {
    actuais.current = ouvintes
  })

  useEffect(() => {
    const echo = tempoReal()
    if (!echo || !canal) return

    echo
      .private(canal)
      .listen('.posicao', (e: EventoPosicao) => actuais.current.posicao?.(e))
      .listen('.viagem.estado', (e: EventoEstado) => actuais.current.estado?.(e))
      .listen('.embarque', (e: EventoEmbarque) => actuais.current.embarque?.(e))

    return () => echo.leave(canal)
  }, [canal])
}
