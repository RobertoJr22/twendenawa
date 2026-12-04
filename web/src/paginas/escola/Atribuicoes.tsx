import { Plus, Route } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo, CampoLivre } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useDaEscola, useGravarNaEscola } from '@/escola/hooks'
import { ApiError } from '@/lib/api'
import { formatarDia } from '@/lib/formatos'
import type { Atribuicao, MotoristaDaEscola, Rota, Turno, Veiculo } from '@/lib/tipos'

interface Dados {
  motorista_id: string
  veiculo_id: string
  rota_id: string
  turno_id: string
  inicio: string
}

const VAZIO: Dados = { motorista_id: '', veiculo_id: '', rota_id: '', turno_id: '', inicio: '' }

function Escolha({ rotulo, valor, aoMudar, erro, opcoes }: { rotulo: string; valor: string; aoMudar: (v: string) => void; erro?: string; opcoes: { id: number; nome: string }[] }) {
  return (
    <CampoLivre rotulo={rotulo} erro={erro}>
      <Select value={valor} onValueChange={aoMudar}>
        <SelectTrigger className="w-full" aria-invalid={erro ? true : undefined}>
          <SelectValue placeholder="Escolha" />
        </SelectTrigger>
        <SelectContent>
          {opcoes.length === 0 && (
            <SelectItem value="nenhum" disabled>
              Nenhum disponível
            </SelectItem>
          )}
          {opcoes.map((o) => (
            <SelectItem key={o.id} value={String(o.id)}>
              {o.nome}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </CampoLivre>
  )
}

export function Atribuicoes() {
  const [params, setParams] = useSearchParams()
  const [todas, setTodas] = useState(false)
  const atribuicoes = useDaEscola<Atribuicao[]>('atribuicoes', { todas: todas || undefined })
  const motoristas = useDaEscola<MotoristaDaEscola[]>('motoristas')
  const veiculos = useDaEscola<Veiculo[]>('veiculos', { ativo: true })
  const rotas = useDaEscola<Rota[]>('rotas', { ativo: true })
  const turnos = useDaEscola<Turno[]>('turnos')
  const { criar, accao } = useGravarNaEscola<Atribuicao>('atribuicoes')
  const [novo, setNovo] = useState(false)
  const [aTerminar, setATerminar] = useState<Atribuicao | null>(null)
  const [dados, setDados] = useState<Dados>(VAZIO)
  const erro = criar.error instanceof ApiError ? criar.error : null

  function abrirNova(motoristaId = '') {
    criar.reset()
    setDados({ ...VAZIO, motorista_id: motoristaId })
    setNovo(true)
  }

  // Vindo de "Atribuir" na lista de motoristas: abre já com o motorista escolhido.
  const motoristaPedido = params.get('motorista')
  useEffect(() => {
    if (motoristaPedido) {
      abrirNova(motoristaPedido)
      setParams({}, { replace: true })
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [motoristaPedido])

  const livres = (motoristas.data ?? []).filter((m) => (!m.atribuicao && !m.carta_expirada) || String(m.motorista_id) === dados.motorista_id)

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Atribuições"
        descricao="Quem conduz que veículo, em que rota e turno. Para mudar, termine a atribuição e crie outra (fica o histórico)."
        accoes={
          <Button onClick={() => abrirNova()}>
            <Plus /> Nova atribuição
          </Button>
        }
      />

      <div className="flex items-center gap-2">
        <Switch id="todas" checked={todas} onCheckedChange={setTodas} />
        <Label htmlFor="todas">Mostrar também as terminadas</Label>
      </div>

      <EstadoConsulta consulta={atribuicoes} icone={Route} vazio="Sem atribuições activas. Crie uma para o motorista poder abrir viagens.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Motorista</TableHead>
                  <TableHead>Veículo</TableHead>
                  <TableHead>Rota</TableHead>
                  <TableHead>Turno</TableHead>
                  <TableHead>Período</TableHead>
                  <TableHead className="w-24" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((a) => (
                  <TableRow key={a.id} className={a.activa ? '' : 'text-muted-foreground'}>
                    <TableCell className="font-medium">{a.motorista?.utilizador.nome}</TableCell>
                    <TableCell className="font-mono">{a.veiculo?.matricula}</TableCell>
                    <TableCell>{a.rota?.nome}</TableCell>
                    <TableCell>
                      {a.turno?.nome} <span className="text-xs">({a.turno?.hora_ida})</span>
                    </TableCell>
                    <TableCell>
                      {a.activa ? (
                        <>
                          desde {formatarDia(a.inicio)} <Badge variant="secondary">Activa</Badge>
                        </>
                      ) : (
                        `${formatarDia(a.inicio)} – ${formatarDia(a.fim)}`
                      )}
                    </TableCell>
                    <TableCell className="text-right">
                      {a.activa && (
                        <Button
                          variant="ghost"
                          size="sm"
                          className="text-destructive"
                          onClick={() => {
                            accao.reset()
                            setATerminar(a)
                          }}
                        >
                          Terminar
                        </Button>
                      )}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>

      <DialogoFormulario
        aberto={novo}
        aoMudar={setNovo}
        titulo="Nova atribuição"
        descricao="O motorista passa a ver esta rota e pode abrir as viagens de ida e regresso."
        erro={criar.error}
        aGuardar={criar.isPending}
        aoSubmeter={() =>
          criar.mutate(
            {
              motorista_id: Number(dados.motorista_id) || null,
              veiculo_id: Number(dados.veiculo_id) || null,
              rota_id: Number(dados.rota_id) || null,
              turno_id: Number(dados.turno_id) || null,
              ...(dados.inicio ? { inicio: dados.inicio } : {}),
            },
            { onSuccess: () => (toast.success('Atribuição criada.'), setNovo(false)) },
          )
        }
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Escolha
            rotulo="Motorista"
            valor={dados.motorista_id}
            aoMudar={(v) => setDados({ ...dados, motorista_id: v })}
            erro={erro?.campo('motorista_id')}
            opcoes={livres.map((m) => ({ id: m.motorista_id, nome: m.utilizador.nome }))}
          />
          <Escolha
            rotulo="Veículo"
            valor={dados.veiculo_id}
            aoMudar={(v) => setDados({ ...dados, veiculo_id: v })}
            erro={erro?.campo('veiculo_id')}
            opcoes={(veiculos.data ?? []).map((v) => ({ id: v.id, nome: `${v.matricula} · ${v.capacidade} lugares` }))}
          />
          <Escolha
            rotulo="Rota"
            valor={dados.rota_id}
            aoMudar={(v) => setDados({ ...dados, rota_id: v })}
            erro={erro?.campo('rota_id')}
            opcoes={(rotas.data ?? []).map((r) => ({ id: r.id, nome: r.nome }))}
          />
          <Escolha
            rotulo="Turno"
            valor={dados.turno_id}
            aoMudar={(v) => setDados({ ...dados, turno_id: v })}
            erro={erro?.campo('turno_id')}
            opcoes={(turnos.data ?? []).filter((t) => t.ativo).map((t) => ({ id: t.id, nome: `${t.nome} (${t.hora_ida})` }))}
          />
          <Campo
            rotulo="Começa em (opcional)"
            type="date"
            value={dados.inicio}
            onChange={(e) => setDados({ ...dados, inicio: e.target.value })}
            erro={erro?.campo('inicio')}
            ajuda="Por omissão, hoje."
          />
        </div>
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aTerminar !== null}
        aoMudar={(v) => !v && setATerminar(null)}
        titulo="Terminar a atribuição?"
        descricao={`${aTerminar?.motorista?.utilizador.nome} deixa de conduzir ${aTerminar?.veiculo?.matricula} na ${aTerminar?.rota?.nome}. Fica no histórico.`}
        rotulo="Terminar"
        erro={accao.error}
        aExecutar={accao.isPending}
        aoConfirmar={() =>
          aTerminar && accao.mutate({ id: aTerminar.id, accao: 'terminar' }, { onSuccess: () => (toast.success('Atribuição terminada.'), setATerminar(null)) })
        }
      />
    </div>
  )
}
