import { Bus, Check, CircleSlash, LocateFixed, LocateOff, LogOut, Play, Square, TriangleAlert, X } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { CampoLivre } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario, ErroGeral } from '@/components/Dialogos'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Skeleton } from '@/components/ui/skeleton'
import { Textarea } from '@/components/ui/textarea'
import { ApiError, mensagemDeErro } from '@/lib/api'
import type { Atribuicao, Esperado, Ocorrencia, ViagemComEsperados } from '@/lib/tipos'
import { CATEGORIAS_OCORRENCIA, hora, textoAtraso, TIPOS_VIAGEM } from '@/viagens/apresentacao'
import { BadgeEstadoViagem } from '@/viagens/Badges'
import { ListaEsperados, MapaViagem } from '@/viagens/componentes'
import { type EstadoGps, useAccoesViagem, useAtribuicao, useEnvioGps, useViagemActual } from '@/viagens/motorista'

export function ViagemDeHoje() {
  const atribuicao = useAtribuicao()
  const actual = useViagemActual()

  const erro = atribuicao.error ?? actual.error
  if (erro) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{mensagemDeErro(erro)}</AlertDescription>
      </Alert>
    )
  }
  if (atribuicao.isPending || actual.isPending) {
    return (
      <div className="grid gap-4">
        <Skeleton className="h-10 w-64" />
        <Skeleton className="h-48" />
      </div>
    )
  }

  if (actual.data) return <ViagemAberta viagem={actual.data} atribuicao={atribuicao.data} />
  return <SemViagem atribuicao={atribuicao.data} />
}

function ResumoAtribuicao({ a }: { a: Atribuicao }) {
  const v = a.veiculo
  return (
    <dl className="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
      <dt className="text-muted-foreground">Escola</dt>
      <dd>{a.escola?.nome}</dd>
      <dt className="text-muted-foreground">Veículo</dt>
      <dd>
        {v?.matricula} {v?.modelo && `· ${v.modelo.marca?.nome ?? ''} ${v.modelo.nome}`} {v?.cor && `· ${v.cor}`}
      </dd>
      <dt className="text-muted-foreground">Rota</dt>
      <dd>
        {a.rota?.nome} · {a.rota?.paragens?.length ?? 0} paragens
      </dd>
      <dt className="text-muted-foreground">Turno</dt>
      <dd>
        {a.turno?.nome} · ida {a.turno?.hora_ida} · regresso {a.turno?.hora_regresso}
      </dd>
    </dl>
  )
}

function SemViagem({ atribuicao }: { atribuicao: Atribuicao | null | undefined }) {
  const { abrir } = useAccoesViagem(undefined)

  if (!atribuicao) {
    return (
      <div className="grid gap-6">
        <Cabecalho titulo="Viagem de hoje" />
        <Card className="items-center gap-2 py-12 text-center text-muted-foreground">
          <Bus className="size-8" />
          <p>Ainda não tem uma atribuição activa.</p>
          <p className="text-sm">A escola tem de lhe atribuir um veículo, uma rota e um turno.</p>
        </Card>
      </div>
    )
  }

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Viagem de hoje" descricao="Abra a viagem para ver a lista de estudantes. Pode arrancar a partir de pouco antes da hora do turno." />
      <Card>
        <CardHeader>
          <CardTitle>A sua atribuição</CardTitle>
        </CardHeader>
        <CardContent className="grid gap-4">
          <ResumoAtribuicao a={atribuicao} />
          <ErroGeral erro={abrir.error} />
          <div className="flex flex-wrap gap-2">
            {(['ida', 'regresso'] as const).map((tipo) => (
              <Button key={tipo} disabled={abrir.isPending} onClick={() => abrir.mutate(tipo, { onSuccess: () => toast.success(`Viagem de ${TIPOS_VIAGEM[tipo].toLowerCase()} aberta.`) })}>
                <Bus /> Abrir viagem de {TIPOS_VIAGEM[tipo].toLowerCase()}
              </Button>
            ))}
          </div>
        </CardContent>
      </Card>
      <MapaViagem className="h-80" paragens={atribuicao.rota?.paragens} />
    </div>
  )
}

const TEXTO_GPS: Record<EstadoGps, string> = {
  desligado: 'GPS desligado: a posição só é enviada com a viagem em curso.',
  a_pedir: 'À espera do GPS do telemóvel…',
  activo: 'A enviar a posição.',
  negado: 'Sem permissão para usar a localização. Autorize-a no navegador para as famílias verem o transporte.',
  indisponivel: 'Não foi possível obter a localização deste aparelho.',
}

function ViagemAberta({ viagem: { data: viagem, esperados }, atribuicao }: { viagem: ViagemComEsperados; atribuicao: Atribuicao | null | undefined }) {
  const { ciclo, embarque } = useAccoesViagem(viagem.id)
  const emCurso = viagem.estado === 'em_curso'
  const gps = useEnvioGps(viagem.id, emCurso)
  const [confirmar, setConfirmar] = useState<'terminar' | 'cancelar' | null>(null)
  const [ocorrencia, setOcorrencia] = useState(false)
  const [aMarcar, setAMarcar] = useState<number | null>(null)

  const aBordo = esperados.filter((e) => e.situacao === 'a_bordo').length

  function marcar(e: Esperado, accao: 'embarcar' | 'desembarcar' | 'ausente') {
    setAMarcar(e.estudante_id)
    embarque.mutate(
      { estudante_id: e.estudante_id, accao },
      { onError: (erro) => toast.error(mensagemDeErro(erro)), onSettled: () => setAMarcar(null) },
    )
  }

  function accoes(e: Esperado) {
    if (!emCurso) return null
    const ocupado = aMarcar === e.estudante_id
    const nome = e.estudante.nome
    if (e.situacao === 'por_embarcar') {
      return (
        <div className="flex gap-1">
          <Button size="sm" disabled={ocupado} onClick={() => marcar(e, 'embarcar')} aria-label={`Embarcar ${nome}`}>
            <Check /> Embarcou
          </Button>
          <Button size="sm" variant="outline" disabled={ocupado} onClick={() => marcar(e, 'ausente')} aria-label={`Ausente ${nome}`}>
            <CircleSlash /> Ausente
          </Button>
        </div>
      )
    }
    if (e.situacao === 'a_bordo') {
      return (
        <Button size="sm" variant="outline" disabled={ocupado} onClick={() => marcar(e, 'desembarcar')} aria-label={`Desembarcar ${nome}`}>
          <LogOut /> Entregue
        </Button>
      )
    }
    return null
  }

  const correrCiclo = (accao: 'iniciar' | 'terminar' | 'cancelar', sucesso: string) =>
    ciclo.mutate(accao, {
      onSuccess: () => {
        toast.success(sucesso)
        setConfirmar(null)
      },
    })

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo={`Viagem de ${TIPOS_VIAGEM[viagem.tipo].toLowerCase()}`}
        descricao={`${viagem.rota?.nome ?? ''} · ${viagem.turno?.nome ?? ''} · prevista ${hora(viagem.hora_prevista)}${viagem.iniciada_em ? ` · saiu ${hora(viagem.iniciada_em)}` : ''}`}
        accoes={<BadgeEstadoViagem estado={viagem.estado} />}
      />

      <Card>
        <CardContent className="grid gap-3">
          {!confirmar && <ErroGeral erro={ciclo.error} />}
          {textoAtraso(viagem.atraso_minutos) && <p className="text-sm text-amber-700">{textoAtraso(viagem.atraso_minutos)}</p>}
          <div className="flex flex-wrap gap-2">
            {viagem.estado === 'preparacao' && (
              <>
                <Button disabled={ciclo.isPending} onClick={() => correrCiclo('iniciar', 'Viagem iniciada. Boa viagem!')}>
                  <Play /> Iniciar viagem
                </Button>
                <Button variant="outline" onClick={() => (ciclo.reset(), setConfirmar('cancelar'))}>
                  <X /> Cancelar
                </Button>
              </>
            )}
            {emCurso && (
              <>
                <Button onClick={() => (ciclo.reset(), setConfirmar('terminar'))}>
                  <Square /> Terminar viagem
                </Button>
                <Button variant="outline" onClick={() => setOcorrencia(true)}>
                  <TriangleAlert /> Registar ocorrência
                </Button>
              </>
            )}
          </div>
          {emCurso && (
            <p className={gps.estado === 'activo' || gps.estado === 'a_pedir' ? 'flex items-center gap-1.5 text-sm text-emerald-700' : 'flex items-center gap-1.5 text-sm text-amber-700'}>
              {gps.estado === 'activo' ? <LocateFixed className="size-4" /> : <LocateOff className="size-4" />}
              {TEXTO_GPS[gps.estado]}
              {gps.emEspera > 1 && ` (${gps.emEspera} por enviar)`}
            </p>
          )}
        </CardContent>
      </Card>

      <div className="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <Card>
          <CardHeader>
            <CardTitle>Estudantes</CardTitle>
            <CardDescription>
              {esperados.length} na lista · {aBordo} a bordo
              {viagem.estado === 'preparacao' && ' · inicie a viagem para marcar embarques'}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <ListaEsperados esperados={esperados} accoes={accoes} />
          </CardContent>
        </Card>
        <MapaViagem className="h-80 lg:h-[28rem]" paragens={atribuicao?.rota?.paragens} veiculo={gps.ultima} />
      </div>

      <DialogoConfirmar
        aberto={confirmar !== null}
        aoMudar={(v) => !v && setConfirmar(null)}
        titulo={confirmar === 'terminar' ? 'Terminar a viagem?' : 'Cancelar a viagem?'}
        descricao={
          confirmar === 'terminar'
            ? aBordo > 0
              ? `Ainda há ${aBordo} ${aBordo === 1 ? 'estudante' : 'estudantes'} a bordo; ficam dados como entregues.`
              : 'Todos os estudantes foram entregues.'
            : 'A viagem não chegou a arrancar e fica cancelada.'
        }
        rotulo={confirmar === 'terminar' ? 'Terminar' : 'Cancelar viagem'}
        erro={ciclo.error}
        aExecutar={ciclo.isPending}
        aoConfirmar={() => confirmar && correrCiclo(confirmar, confirmar === 'terminar' ? 'Viagem terminada.' : 'Viagem cancelada.')}
      />

      <NovaOcorrencia viagemId={viagem.id} aberto={ocorrencia} aoMudar={setOcorrencia} />
    </div>
  )
}

function NovaOcorrencia({ viagemId, aberto, aoMudar }: { viagemId: number; aberto: boolean; aoMudar: (v: boolean) => void }) {
  const { ocorrencia } = useAccoesViagem(viagemId)
  const [categoria, setCategoria] = useState<Ocorrencia['categoria']>('atraso')
  const [descricao, setDescricao] = useState('')
  const erro = ocorrencia.error instanceof ApiError ? ocorrencia.error : null

  function mudar(v: boolean) {
    if (v) {
      ocorrencia.reset()
      setCategoria('atraso')
      setDescricao('')
    }
    aoMudar(v)
  }

  return (
    <DialogoFormulario
      aberto={aberto}
      aoMudar={mudar}
      titulo="Registar ocorrência"
      descricao="A escola é avisada logo."
      erro={ocorrencia.error}
      aGuardar={ocorrencia.isPending}
      rotuloGuardar="Registar"
      aoSubmeter={() => ocorrencia.mutate({ categoria, descricao }, { onSuccess: () => (toast.success('Ocorrência registada.'), aoMudar(false)) })}
    >
      <CampoLivre rotulo="Categoria" erro={erro?.campo('categoria')}>
        <Select value={categoria} onValueChange={(v) => setCategoria(v as Ocorrencia['categoria'])}>
          <SelectTrigger className="w-full" aria-label="Categoria">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            {Object.entries(CATEGORIAS_OCORRENCIA).map(([valor, rotulo]) => (
              <SelectItem key={valor} value={valor}>
                {rotulo}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </CampoLivre>
      <CampoLivre rotulo="O que aconteceu" erro={erro?.campo('descricao')}>
        <Textarea aria-label="O que aconteceu" value={descricao} onChange={(e) => setDescricao(e.target.value)} rows={4} />
      </CampoLivre>
    </DialogoFormulario>
  )
}
