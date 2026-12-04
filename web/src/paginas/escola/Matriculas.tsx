import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Bus, Search, Users } from 'lucide-react'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Paginacao } from '@/components/Paginacao'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { chaveEscola, useDaEscola, useEscolaId, useGravarNaEscola } from '@/escola/hooks'
import { type DadosTransporte, useAdiado } from '@/ligacoes/hooks'
import { NovoPedido } from '@/ligacoes/NovoPedido'
import { SeletorTransporte } from '@/ligacoes/SeletorTransporte'
import { api, ApiError } from '@/lib/api'
import type { Ligacao, Paginado, Rota, Turno } from '@/lib/tipos'

const TODAS = 'todas'

function Falta() {
  return <span className="text-amber-700">por definir</span>
}

export function Matriculas() {
  const escolaId = useEscolaId()
  const [params, setParams] = useSearchParams()
  const [pesquisa, setPesquisa] = useState('')
  const [pagina, setPagina] = useState(1)
  const [aEditar, setAEditar] = useState<Ligacao | null>(null)
  const [transporte, setTransporte] = useState<DadosTransporte>({})
  const { editar } = useGravarNaEscola<Ligacao>('matriculas')
  const rotas = useDaEscola<Rota[]>('rotas')
  const turnos = useDaEscola<Turno[]>('turnos')

  const semTransporte = params.get('sem_transporte') === '1'
  const rotaId = params.get('rota_id') ?? TODAS
  const turnoId = params.get('turno_id') ?? TODAS
  const termo = useAdiado(pesquisa.trim())

  const filtro = (chave: string, valor: string | null) => {
    const novos = new URLSearchParams(params)
    if (valor && valor !== TODAS) novos.set(chave, valor)
    else novos.delete(chave)
    setParams(novos, { replace: true })
    setPagina(1)
  }

  const parametros = {
    page: pagina,
    pesquisa: termo || undefined,
    rota_id: rotaId === TODAS ? undefined : rotaId,
    turno_id: turnoId === TODAS ? undefined : turnoId,
    sem_transporte: semTransporte || undefined,
  }
  const matriculas = useQuery({
    queryKey: [...chaveEscola(escolaId, 'matriculas'), parametros],
    queryFn: () => api.get<Paginado<Ligacao>>(`/escolas/${escolaId}/matriculas`, parametros),
    placeholderData: keepPreviousData,
  })

  const erro = editar.error instanceof ApiError ? editar.error : null

  function abrir(m: Ligacao) {
    editar.reset()
    setTransporte({ rota_id: m.transporte?.rota?.id ?? null, paragem_id: m.transporte?.paragem?.id ?? null, turno_id: m.transporte?.turno?.id ?? null })
    setAEditar(m)
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Estudantes"
        descricao="Estudantes matriculados no transporte da escola, com a rota, a paragem e o turno de cada um."
        accoes={<NovoPedido />}
      />

      <div className="flex flex-wrap items-end gap-3">
        <div className="relative min-w-56 flex-1">
          <Search className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
          <Input
            className="pl-8"
            placeholder="Nome ou @username"
            aria-label="Pesquisar estudante"
            value={pesquisa}
            onChange={(e) => {
              setPesquisa(e.target.value)
              setPagina(1)
            }}
          />
        </div>
        <Select value={rotaId} onValueChange={(v) => filtro('rota_id', v)}>
          <SelectTrigger className="w-44" aria-label="Rota">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODAS}>Todas as rotas</SelectItem>
            {rotas.data?.map((r) => (
              <SelectItem key={r.id} value={String(r.id)}>
                {r.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <Select value={turnoId} onValueChange={(v) => filtro('turno_id', v)}>
          <SelectTrigger className="w-40" aria-label="Turno">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODAS}>Todos os turnos</SelectItem>
            {turnos.data?.map((t) => (
              <SelectItem key={t.id} value={String(t.id)}>
                {t.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <div className="flex h-9 items-center gap-2">
          <Switch id="sem-transporte" checked={semTransporte} onCheckedChange={(v) => filtro('sem_transporte', v ? '1' : null)} />
          <Label htmlFor="sem-transporte">Só sem transporte definido</Label>
        </div>
      </div>

      <EstadoConsulta
        consulta={{ ...matriculas, data: matriculas.data?.data }}
        icone={Users}
        vazio={semTransporte ? 'Todos os estudantes têm rota, paragem e turno.' : 'Nenhum estudante encontrado.'}
      >
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Estudante</TableHead>
                  <TableHead>Rota</TableHead>
                  <TableHead>Paragem</TableHead>
                  <TableHead>Turno</TableHead>
                  <TableHead className="w-32" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((m) => (
                  <TableRow key={m.id}>
                    <TableCell>
                      <span className="block font-medium">{m.estudante?.nome}</span>
                      <span className="text-xs text-muted-foreground">@{m.estudante?.username}</span>
                    </TableCell>
                    <TableCell>{m.transporte?.rota?.nome ?? <Falta />}</TableCell>
                    <TableCell>{m.transporte?.paragem ? `${m.transporte.paragem.ordem}. ${m.transporte.paragem.nome}` : <Falta />}</TableCell>
                    <TableCell>
                      {m.transporte?.turno ? (
                        <>
                          {m.transporte.turno.nome} <Badge variant="outline">{m.transporte.turno.hora_ida}</Badge>
                        </>
                      ) : (
                        <Falta />
                      )}
                    </TableCell>
                    <TableCell className="text-right">
                      <Button variant="outline" size="sm" onClick={() => abrir(m)}>
                        <Bus /> Transporte
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>

      {matriculas.data && <Paginacao meta={matriculas.data.meta} aoMudar={setPagina} />}

      <DialogoFormulario
        aberto={aEditar !== null}
        aoMudar={(v) => !v && setAEditar(null)}
        titulo={`Transporte de ${aEditar?.estudante?.nome ?? ''}`}
        descricao="O estudante aparece na lista do motorista da rota e turno escolhidos."
        erro={editar.error}
        aGuardar={editar.isPending}
        largo
        aoSubmeter={() =>
          aEditar &&
          editar.mutate({ id: aEditar.id, dados: transporte }, { onSuccess: () => (toast.success('Transporte guardado.'), setAEditar(null)) })
        }
      >
        <SeletorTransporte
          escolaId={escolaId}
          valor={transporte}
          aoMudar={setTransporte}
          erros={{ rota_id: erro?.campo('rota_id'), paragem_id: erro?.campo('paragem_id'), turno_id: erro?.campo('turno_id') }}
        />
      </DialogoFormulario>
    </div>
  )
}
