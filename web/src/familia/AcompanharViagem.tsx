import { useQueryClient } from '@tanstack/react-query'
import { BusFront, Radio } from 'lucide-react'
import { useState } from 'react'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { mensagemDeErro } from '@/lib/api'
import { haQuantoTempo } from '@/lib/formatos'
import { hora, textoAtraso, TIPOS_VIAGEM } from '@/viagens/apresentacao'
import { BadgeEstadoViagem, BadgeSituacao } from '@/viagens/Badges'
import { MapaViagem } from '@/viagens/componentes'
import { useCanal } from '@/viagens/tempo-real'
import { type Alvo, chaveFamilia, useViagemDaFamilia } from './hooks'

type Ponto = { latitude: number; longitude: number; registada_em: string }

/**
 * A viagem de hoje do estudante, ao vivo: o transporte no mapa (canal viagem.{id}), a sua
 * paragem realçada e a situação dele (actualizada pelas notificações de embarque).
 */
export function AcompanharViagem({ alvo }: { alvo: Alvo }) {
  const queryClient = useQueryClient()
  const consulta = useViagemDaFamilia(alvo)
  const v = consulta.data

  // Posições em directo depois das que vieram com a viagem (só as mais recentes que elas).
  const [aoVivo, setAoVivo] = useState<Ponto[]>([])
  useCanal(v ? `viagem.${v.data.id}` : null, {
    posicao: (p) => setAoVivo((l) => [...l, p]),
    estado: () => queryClient.invalidateQueries({ queryKey: chaveFamilia(alvo, 'viagem-actual') }),
  })

  if (consulta.error) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{mensagemDeErro(consulta.error)}</AlertDescription>
      </Alert>
    )
  }
  if (consulta.isPending) return <Skeleton className="h-80" />

  if (!v) {
    return (
      <Card className="items-center gap-2 py-12 text-center text-muted-foreground">
        <BusFront className="size-8" />
        <p>Não há nenhuma viagem a decorrer agora.</p>
        <p className="text-sm">Quando o motorista abrir a viagem, aparece aqui com o transporte no mapa.</p>
      </Card>
    )
  }

  const viagem = v.data
  const gravados: Ponto[] = v.trajecto?.pontos ?? (v.ultima_posicao ? [v.ultima_posicao] : [])
  const fimGravado = gravados.length ? Date.parse(gravados[gravados.length - 1].registada_em) : 0
  const pontos = [...gravados, ...aoVivo.filter((p) => Date.parse(p.registada_em) > fimGravado)]
  const ultimo = pontos.at(-1) ?? null
  const minhaParagem = v.paragens.find((p) => p.id === v.minha_paragem_id)

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex flex-wrap items-center gap-2">
          Viagem de {TIPOS_VIAGEM[viagem.tipo].toLowerCase()} · {viagem.rota?.nome}
          <BadgeEstadoViagem estado={viagem.estado} />
        </CardTitle>
        <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
          <BadgeSituacao situacao={v.minha_situacao} />
          {minhaParagem && <span>Paragem {minhaParagem.ordem}. {minhaParagem.nome}</span>}
        </div>
      </CardHeader>
      <CardContent className="grid gap-3">
        <MapaViagem className="h-80 md:h-[26rem]" paragens={v.paragens} trajecto={pontos} veiculo={ultimo} destaque={v.minha_paragem_id} />
        <div className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
          {viagem.estado === 'em_curso' ? (
            <span className="flex items-center gap-1.5 text-emerald-700">
              <Radio className="size-4" /> Ao vivo{ultimo && ` · última posição ${haQuantoTempo(ultimo.registada_em)}`}
            </span>
          ) : (
            <span>O transporte ainda não arrancou.</span>
          )}
          <span>
            Prevista {hora(viagem.hora_prevista)}
            {viagem.iniciada_em && ` · saiu ${hora(viagem.iniciada_em)}`}
          </span>
          {textoAtraso(viagem.atraso_minutos) && <span className="text-amber-700">{textoAtraso(viagem.atraso_minutos)}</span>}
          <span>
            {viagem.motorista?.utilizador.nome} · {viagem.veiculo?.matricula}
            {viagem.veiculo?.cor && ` (${viagem.veiculo.cor})`}
          </span>
        </div>
      </CardContent>
    </Card>
  )
}
