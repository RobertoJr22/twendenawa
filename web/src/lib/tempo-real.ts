import Echo from 'laravel-echo'
import Pusher from 'pusher-js'
import { API_URL, token } from './api'

/**
 * Ligação ao Reverb (protocolo Pusher). Uma só instância por sessão; os canais
 * privados são autorizados em /api/broadcasting/auth com o token Bearer.
 *
 * Os eventos da API têm nomes próprios: escute-os com ponto à frente (`.posicao`).
 */

declare global {
  interface Window {
    Pusher: typeof Pusher
  }
}

let instancia: Echo<'reverb'> | null = null

export function tempoReal(): Echo<'reverb'> | null {
  const actual = token.ler()
  const chave = import.meta.env.VITE_REVERB_APP_KEY
  if (!actual || !chave) return null

  if (!instancia) {
    window.Pusher = Pusher
    const https = (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https'
    const porta = Number(import.meta.env.VITE_REVERB_PORT ?? (https ? 443 : 8080))

    instancia = new Echo({
      broadcaster: 'reverb',
      key: chave,
      wsHost: import.meta.env.VITE_REVERB_HOST ?? 'localhost',
      wsPort: porta,
      wssPort: porta,
      forceTLS: https,
      enabledTransports: ['ws', 'wss'],
      authEndpoint: `${API_URL}/broadcasting/auth`,
      auth: { headers: { Authorization: `Bearer ${actual}`, Accept: 'application/json' } },
    })
  }

  return instancia
}

export function desligarTempoReal(): void {
  instancia?.disconnect()
  instancia = null
}
