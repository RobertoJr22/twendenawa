import { Bell } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { Button } from '@/components/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import { haQuantoTempo } from '@/lib/formatos'
import { useMarcarLida, useMarcarTodasLidas, useResumoNotificacoes } from './hooks'

export function SinoNotificacoes() {
  const [aberto, setAberto] = useState(false)
  const { data } = useResumoNotificacoes()
  const marcarLida = useMarcarLida()
  const marcarTodas = useMarcarTodasLidas()

  const total = data?.meta.nao_lidas ?? 0
  const ultimas = data?.data ?? []

  return (
    <Popover open={aberto} onOpenChange={setAberto}>
      <PopoverTrigger asChild>
        <Button variant="ghost" size="icon" className="relative" aria-label={`Notificações (${total} por ler)`}>
          <Bell />
          {total > 0 && (
            <span className="absolute -top-0.5 -right-0.5 min-w-4 rounded-full bg-destructive px-1 text-[10px] leading-4 font-semibold text-white">
              {total > 99 ? '99+' : total}
            </span>
          )}
        </Button>
      </PopoverTrigger>
      <PopoverContent align="end" className="w-80 p-0">
        <div className="flex items-center justify-between border-b px-3 py-2">
          <span className="text-sm font-medium">Notificações</span>
          {total > 0 && (
            <Button variant="link" size="xs" onClick={() => marcarTodas.mutate()} disabled={marcarTodas.isPending}>
              Marcar todas como lidas
            </Button>
          )}
        </div>
        {ultimas.length === 0 ? (
          <p className="px-3 py-6 text-center text-sm text-muted-foreground">Não tem notificações por ler.</p>
        ) : (
          <ul className="max-h-80 divide-y overflow-y-auto">
            {ultimas.map((n) => (
              <li key={n.id}>
                <button
                  type="button"
                  className="w-full px-3 py-2 text-left text-sm hover:bg-muted"
                  onClick={() => marcarLida.mutate(n.id)}
                  title="Marcar como lida"
                >
                  <span className="block">{n.mensagem}</span>
                  <span className="text-xs text-muted-foreground">{haQuantoTempo(n.criada_em)}</span>
                </button>
              </li>
            ))}
          </ul>
        )}
        <div className="border-t px-3 py-2 text-center">
          <Link to="/notificacoes" className="text-sm text-primary hover:underline" onClick={() => setAberto(false)}>
            Ver todas
          </Link>
        </div>
      </PopoverContent>
    </Popover>
  )
}
