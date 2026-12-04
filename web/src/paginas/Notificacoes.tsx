import { Bell, Bus, MapPin, TriangleAlert, UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Cabecalho } from '@/components/Cabecalho'
import { Paginacao } from '@/components/Paginacao'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { mensagemDeErro } from '@/lib/api'
import { formatarDataHora, haQuantoTempo } from '@/lib/formatos'
import { cn } from '@/lib/utils'
import { useMarcarLida, useMarcarTodasLidas, useNotificacoes } from '@/notificacoes/hooks'

const ICONES = { ligacao: UserPlus, embarque: Bus, chegada_proxima: MapPin, ocorrencia: TriangleAlert } as const

export function Notificacoes() {
  const [pagina, setPagina] = useState(1)
  const [soNaoLidas, setSoNaoLidas] = useState(false)
  const { data, isPending, error } = useNotificacoes(pagina, soNaoLidas)
  const marcarLida = useMarcarLida()
  const marcarTodas = useMarcarTodasLidas()

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Notificações"
        descricao={data ? `${data.meta.nao_lidas} por ler` : undefined}
        accoes={
          (data?.meta.nao_lidas ?? 0) > 0 && (
            <Button variant="outline" onClick={() => marcarTodas.mutate()} disabled={marcarTodas.isPending}>
              Marcar todas como lidas
            </Button>
          )
        }
      />

      <Tabs
        value={soNaoLidas ? 'nao-lidas' : 'todas'}
        onValueChange={(v) => {
          setSoNaoLidas(v === 'nao-lidas')
          setPagina(1)
        }}
      >
        <TabsList>
          <TabsTrigger value="todas">Todas</TabsTrigger>
          <TabsTrigger value="nao-lidas">Por ler</TabsTrigger>
        </TabsList>
      </Tabs>

      {error ? (
        <Alert variant="destructive">
          <AlertDescription>{mensagemDeErro(error)}</AlertDescription>
        </Alert>
      ) : isPending ? (
        <div className="grid gap-2">
          {[1, 2, 3].map((i) => (
            <Skeleton key={i} className="h-16" />
          ))}
        </div>
      ) : data.data.length === 0 ? (
        <Card className="items-center gap-2 py-12 text-center text-muted-foreground">
          <Bell className="size-8" />
          <p>{soNaoLidas ? 'Leu tudo.' : 'Ainda não recebeu notificações.'}</p>
        </Card>
      ) : (
        <Card className="gap-0 divide-y py-0">
          {data.data.map((n) => {
            const Icone = ICONES[n.tipo as keyof typeof ICONES] ?? Bell
            return (
              <div key={n.id} className={cn('flex items-start gap-3 p-4', !n.lida && 'bg-brand/10')}>
                <Icone className="mt-0.5 size-5 shrink-0 text-primary" />
                <div className="grid flex-1 gap-0.5">
                  <p className={cn('text-sm', !n.lida && 'font-medium')}>{n.mensagem}</p>
                  <p className="text-xs text-muted-foreground" title={formatarDataHora(n.criada_em)}>
                    {haQuantoTempo(n.criada_em)}
                  </p>
                </div>
                {!n.lida && (
                  <Button variant="ghost" size="sm" onClick={() => marcarLida.mutate(n.id)}>
                    Marcar como lida
                  </Button>
                )}
              </div>
            )
          })}
        </Card>
      )}

      {data && <Paginacao meta={data.meta} aoMudar={setPagina} />}
    </div>
  )
}
