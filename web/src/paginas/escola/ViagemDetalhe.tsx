import { useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowLeft, Radio } from 'lucide-react'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Cabecalho } from '@/components/Cabecalho'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { chaveEscola, useDaEscola, useEscolaId } from '@/escola/hooks'
import { api, mensagemDeErro } from '@/lib/api'
import { formatarDia, haQuantoTempo } from '@/lib/formatos'
import type { Paragem, Trajecto, ViagemComEsperados } from '@/lib/tipos'
import { CATEGORIAS_OCORRENCIA, estaActiva, hora, textoAtraso, TIPOS_VIAGEM } from '@/viagens/apresentacao'
import { BadgeEstadoViagem } from '@/viagens/Badges'
import { ListaEsperados, MapaViagem } from '@/viagens/componentes'
import { useCanal } from '@/viagens/tempo-real'

type Ponto = { latitude: number; longitude: number; registada_em?: string }

export function ViagemDetalhe() {
  const { viagemId } = useParams()
  const escolaId = useEscolaId()
  const queryClient = useQueryClient()
  const chave = chaveEscola(escolaId, 'viagens', viagemId ?? '')

  const consulta = useQuery({
    queryKey: [...chave, 'detalhe'],
    queryFn: () => api.get<ViagemComEsperados>(`/escolas/${escolaId}/viagens/${viagemId}`),
  })
  const viagem = consulta.data?.data
  const trajecto = useDaEscola<Trajecto>(`viagens/${viagemId}/trajecto`)
  const paragens = useDaEscola<Paragem[]>(`rotas/${viagem?.rota?.id}/paragens`, undefined, { activo: !!viagem?.rota })

  // Posições recebidas em directo, acrescentadas ao trajecto gravado (só as mais recentes que ele,
  // para não repetir pontos quando o trajecto é recarregado).
  const [aoVivo, setAoVivo] = useState<Ponto[]>([])

  const recarregar = () => queryClient.invalidateQueries({ queryKey: chave })
  useCanal(viagemId ? `viagem.${viagemId}` : null, {
    posicao: (p) => setAoVivo((l) => [...l, p]),
    estado: recarregar,
  })
  // Os embarques só são emitidos no canal da escola (têm dados dos estudantes).
  useCanal(`escola.${escolaId}`, {
    embarque: (e) => String(e.viagem_id) === viagemId && queryClient.invalidateQueries({ queryKey: [...chave, 'detalhe'] }),
  })

  const gravados = trajecto.data?.pontos ?? []
  const fimGravado = gravados.length ? Date.parse(gravados[gravados.length - 1].registada_em) : 0
  const pontos: Ponto[] = [...gravados, ...aoVivo.filter((p) => Date.parse(p.registada_em ?? '') > fimGravado)]
  const ultimo = pontos.at(-1) ?? null

  if (consulta.error) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{mensagemDeErro(consulta.error)}</AlertDescription>
      </Alert>
    )
  }

  const esperados = consulta.data?.esperados ?? []
  const contar = (s: string) => esperados.filter((e) => e.situacao === s).length

  return (
    <div className="grid gap-6">
      <div>
        <Button variant="ghost" size="sm" asChild className="-ml-2">
          <Link to="/escola/viagens">
            <ArrowLeft /> Viagens
          </Link>
        </Button>
      </div>

      {!viagem ? (
        <Skeleton className="h-16" />
      ) : (
        <Cabecalho
          titulo={`${TIPOS_VIAGEM[viagem.tipo]} · ${viagem.rota?.nome ?? ''}`}
          descricao={`${formatarDia(viagem.dia)} · ${viagem.turno?.nome ?? ''} · ${viagem.motorista?.utilizador.nome ?? ''} · ${viagem.veiculo?.matricula ?? ''}`}
          accoes={<BadgeEstadoViagem estado={viagem.estado} />}
        />
      )}

      <div className="grid gap-6 lg:grid-cols-[1fr_24rem]">
        <div className="grid content-start gap-3">
          <MapaViagem className="h-[28rem]" paragens={paragens.data} trajecto={pontos} veiculo={viagem && estaActiva(viagem) ? ultimo : null} />
          <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            {viagem?.estado === 'em_curso' && (
              <span className="flex items-center gap-1.5 text-emerald-700">
                <Radio className="size-4" /> Ao vivo
                {ultimo?.registada_em && ` · última posição ${haQuantoTempo(ultimo.registada_em)}`}
              </span>
            )}
            {viagem && (
              <span>
                Prevista {hora(viagem.hora_prevista)} · saiu {hora(viagem.iniciada_em)} · chegou {hora(viagem.terminada_em)}
              </span>
            )}
            {viagem && textoAtraso(viagem.atraso_minutos) && <span className="text-amber-700">{textoAtraso(viagem.atraso_minutos)}</span>}
            {trajecto.data && <span>{trajecto.data.distancia_km} km percorridos</span>}
          </div>
        </div>

        <div className="grid content-start gap-6">
          <Card>
            <CardHeader>
              <CardTitle>Estudantes</CardTitle>
              <p className="text-sm text-muted-foreground">
                {contar('a_bordo')} a bordo · {contar('desembarcou')} entregues · {contar('ausente')} ausentes · {contar('por_embarcar')} por embarcar
              </p>
            </CardHeader>
            <CardContent>{consulta.data ? <ListaEsperados esperados={esperados} /> : <Skeleton className="h-24" />}</CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Ocorrências</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3">
              {viagem?.ocorrencias?.length ? (
                viagem.ocorrencias.map((o) => (
                  <div key={o.id} className="grid gap-0.5 text-sm">
                    <span>
                      <strong className="font-medium">{CATEGORIAS_OCORRENCIA[o.categoria]}</strong> · {o.descricao}
                    </span>
                    <span className="text-xs text-muted-foreground">{hora(o.registada_em)}</span>
                  </div>
                ))
              ) : (
                <p className="text-sm text-muted-foreground">Sem ocorrências.</p>
              )}
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
