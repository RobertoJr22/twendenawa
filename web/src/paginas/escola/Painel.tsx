import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, Bus, CalendarX, ChevronRight, Pencil, TriangleAlert, Users } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { Link } from 'react-router'
import { toast } from 'sonner'
import { CHAVE_EU } from '@/auth/AuthProvider'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoFormulario } from '@/components/Dialogos'
import { type Localizacao, SeletorBairro } from '@/components/SeletorBairro'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { chaveEscola, useDaEscola, useEscolaId } from '@/escola/hooks'
import { api, ApiError, mensagemDeErro } from '@/lib/api'
import { formatarDia, haQuantoTempo } from '@/lib/formatos'
import type { Escola, Painel as DadosPainel, Recurso } from '@/lib/tipos'

const CATEGORIAS: Record<string, string> = {
  atraso: 'Atraso',
  avaria: 'Avaria',
  incidente: 'Incidente',
  comportamento: 'Comportamento',
  outro: 'Outro',
}

function Numero({ rotulo, valor, icone: Icone, detalhe }: { rotulo: string; valor: number; icone: typeof Bus; detalhe?: ReactNode }) {
  return (
    <Card className="gap-1 p-4">
      <div className="flex items-center justify-between text-sm text-muted-foreground">
        {rotulo}
        <Icone className="size-4" />
      </div>
      <span className="text-3xl font-semibold tabular-nums">{valor}</span>
      {detalhe && <span className="text-xs text-muted-foreground">{detalhe}</span>}
    </Card>
  )
}

function Atencao({ total, texto, para }: { total: number; texto: [string, string]; para: string }) {
  if (total === 0) return null
  return (
    <Link to={para} className="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950 hover:bg-amber-100">
      <AlertTriangle className="size-4 shrink-0" />
      <span className="flex-1">
        <strong className="font-semibold">{total}</strong> {total === 1 ? texto[0] : texto[1]}
      </span>
      <ChevronRight className="size-4" />
    </Link>
  )
}

function useEscola() {
  const escolaId = useEscolaId()
  return useQuery({
    queryKey: [...chaveEscola(escolaId), 'dados'],
    queryFn: async () => (await api.get<Recurso<Escola>>(`/escolas/${escolaId}`)).data,
  })
}

function DadosDaEscola() {
  const escola = useEscola()
  const queryClient = useQueryClient()
  const [aberto, setAberto] = useState(false)
  const [dados, setDados] = useState({ nome: '', nif: '', email: '', telefone: '', morada: '' })
  const [local, setLocal] = useState<Localizacao>({ municipio_id: '', distrito_id: '', bairro_id: '' })

  const guardar = useMutation({
    mutationFn: () =>
      api.patch(`/escolas/${escola.data!.id}`, {
        nome: dados.nome,
        nif: dados.nif || null,
        email: dados.email || null,
        telefone: dados.telefone,
        morada: dados.morada || null,
        ...(local.bairro_id ? { bairro_id: Number(local.bairro_id) } : {}),
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['escola'] })
      queryClient.invalidateQueries({ queryKey: CHAVE_EU }) // o nome da escola aparece no menu da conta
      toast.success('Dados da escola guardados.')
      setAberto(false)
    },
  })
  const erro = guardar.error instanceof ApiError ? guardar.error : null
  const mudar = (campo: keyof typeof dados) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))

  function abrir() {
    const e = escola.data!
    guardar.reset()
    setDados({ nome: e.nome, nif: e.nif ?? '', email: e.email ?? '', telefone: e.telefone ?? '', morada: e.morada ?? '' })
    setLocal({
      municipio_id: e.localizacao ? String(e.localizacao.municipio.id) : '',
      distrito_id: e.localizacao ? String(e.localizacao.distrito.id) : '',
      bairro_id: e.localizacao ? String(e.localizacao.bairro.id) : '',
    })
    setAberto(true)
  }

  const e = escola.data

  return (
    <Card>
      <CardHeader>
        <CardTitle>{e?.nome ?? <Skeleton className="h-5 w-48" />}</CardTitle>
        <CardAction>
          <Button variant="outline" size="sm" disabled={!e} onClick={abrir}>
            <Pencil /> Editar
          </Button>
        </CardAction>
      </CardHeader>
      <CardContent className="grid gap-1 text-sm text-muted-foreground">
        {e && (
          <>
            <span>{[e.morada, e.localizacao?.bairro.nome, e.localizacao?.municipio.nome].filter(Boolean).join(', ') || 'Sem morada'}</span>
            <span>{[e.telefone, e.email].filter(Boolean).join(' · ')}</span>
            {e.totais && (
              <span>
                {e.totais.rotas} rotas · {e.totais.turnos} turnos · {e.totais.veiculos} veículos
              </span>
            )}
          </>
        )}
      </CardContent>

      <DialogoFormulario aberto={aberto} aoMudar={setAberto} titulo="Dados da escola" erro={guardar.error} aGuardar={guardar.isPending} aoSubmeter={() => guardar.mutate()} largo>
        <div className="grid gap-4 sm:grid-cols-2">
          <Campo rotulo="Nome" className="sm:col-span-2" value={dados.nome} onChange={mudar('nome')} erro={erro?.campo('nome')} />
          <Campo rotulo="Telefone" type="tel" value={dados.telefone} onChange={mudar('telefone')} erro={erro?.campo('telefone')} />
          <Campo rotulo="Email (opcional)" type="email" value={dados.email} onChange={mudar('email')} erro={erro?.campo('email')} />
          <Campo rotulo="NIF (opcional)" value={dados.nif} onChange={mudar('nif')} erro={erro?.campo('nif')} />
          <Campo rotulo="Morada (opcional)" value={dados.morada} onChange={mudar('morada')} erro={erro?.campo('morada')} />
        </div>
        <SeletorBairro valor={local} aoMudar={setLocal} erro={erro?.campo('bairro_id')} />
      </DialogoFormulario>
    </Card>
  )
}

export function Painel() {
  const painel = useDaEscola<DadosPainel>('painel')
  const p = painel.data

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Painel" descricao={p ? `Hoje, ${formatarDia(p.dia)}` : undefined} />

      {painel.error && (
        <Alert variant="destructive">
          <AlertDescription>{mensagemDeErro(painel.error)}</AlertDescription>
        </Alert>
      )}

      {!p ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {[1, 2, 3, 4].map((i) => (
            <Skeleton key={i} className="h-28" />
          ))}
        </div>
      ) : (
        <>
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Numero
              rotulo="Viagens em curso"
              valor={p.viagens.em_curso}
              icone={Bus}
              detalhe={`${p.viagens.preparacao} em preparação · ${p.viagens.concluida} concluídas`}
            />
            <Numero rotulo="Estudantes transportados" valor={p.estudantes_transportados} icone={Users} detalhe="hoje" />
            <Numero rotulo="Ausências avisadas" valor={p.ausencias_avisadas} icone={CalendarX} detalhe="hoje" />
            <Numero rotulo="Ocorrências" valor={p.ocorrencias.total} icone={TriangleAlert} detalhe="hoje" />
          </div>

          <div className="grid gap-2">
            <Atencao total={p.atencao.pedidos_pendentes} texto={['pedido de ligação à espera de resposta', 'pedidos de ligação à espera de resposta']} para="/ligacoes" />
            <Atencao total={p.atencao.matriculas_sem_transporte} texto={['estudante sem rota, paragem ou turno', 'estudantes sem rota, paragem ou turno']} para="/escola/matriculas?sem_transporte=1" />
            <Atencao total={p.atencao.cartas_a_expirar_30_dias} texto={['motorista com a carta a expirar em 30 dias', 'motoristas com a carta a expirar em 30 dias']} para="/escola/motoristas" />
          </div>
        </>
      )}

      <div className="grid gap-6 lg:grid-cols-2">
        <DadosDaEscola />
        <Card>
          <CardHeader>
            <CardTitle>Frota</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-2 text-sm">
            {p && (
              <>
                <Link to="/escola/motoristas" className="flex justify-between hover:underline">
                  Motoristas ligados <strong>{p.frota.motoristas_ligados}</strong>
                </Link>
                <Link to="/escola/atribuicoes" className="flex justify-between hover:underline">
                  Atribuições activas <strong>{p.frota.atribuicoes_activas}</strong>
                </Link>
                <Link to="/escola/veiculos" className="flex justify-between hover:underline">
                  Veículos activos <strong>{p.frota.veiculos_activos}</strong>
                </Link>
              </>
            )}
          </CardContent>
        </Card>
      </div>

      {p && p.ocorrencias.ultimas.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle>Últimas ocorrências de hoje</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-3">
            {p.ocorrencias.ultimas.map((o) => (
              <div key={o.id} className="grid gap-0.5 text-sm">
                <span>
                  <strong className="font-medium">{CATEGORIAS[o.categoria] ?? o.categoria}</strong> · {o.descricao}
                </span>
                <span className="text-xs text-muted-foreground">{haQuantoTempo(o.registada_em)}</span>
              </div>
            ))}
          </CardContent>
        </Card>
      )}
    </div>
  )
}
