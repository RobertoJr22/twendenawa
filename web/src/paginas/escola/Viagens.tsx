import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query'
import { Bus, ChevronRight } from 'lucide-react'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Cabecalho } from '@/components/Cabecalho'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Paginacao } from '@/components/Paginacao'
import { Card } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { chaveEscola, useEscolaId } from '@/escola/hooks'
import { api } from '@/lib/api'
import { formatarDia } from '@/lib/formatos'
import type { Paginado, Viagem } from '@/lib/tipos'
import { ESTADOS_VIAGEM, hojeEmLuanda, hora, textoAtraso, TIPOS_VIAGEM } from '@/viagens/apresentacao'
import { BadgeEstadoViagem } from '@/viagens/Badges'
import { useCanal } from '@/viagens/tempo-real'

const TODOS = 'todos'

export function Viagens() {
  const escolaId = useEscolaId()
  const queryClient = useQueryClient()
  const [params, setParams] = useSearchParams()
  const [pagina, setPagina] = useState(1)

  const dia = params.get('dia') || hojeEmLuanda()
  const estado = params.get('estado') ?? TODOS
  const tipo = params.get('tipo') ?? TODOS

  const filtro = (chave: string, valor: string | null) => {
    const novos = new URLSearchParams(params)
    if (valor && valor !== TODOS) novos.set(chave, valor)
    else novos.delete(chave)
    setParams(novos, { replace: true })
    setPagina(1)
  }

  const parametros = { page: pagina, dia, estado: estado === TODOS ? undefined : estado, tipo: tipo === TODOS ? undefined : tipo }
  const viagens = useQuery({
    queryKey: [...chaveEscola(escolaId, 'viagens'), parametros],
    queryFn: () => api.get<Paginado<Viagem>>(`/escolas/${escolaId}/viagens`, parametros),
    placeholderData: keepPreviousData,
  })

  // Viagens que abrem, arrancam ou terminam, e embarques, mudam a lista.
  const actualizar = () => queryClient.invalidateQueries({ queryKey: chaveEscola(escolaId, 'viagens') })
  useCanal(`escola.${escolaId}`, { estado: actualizar, embarque: actualizar })

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Viagens" descricao={`${formatarDia(dia)} · actualiza-se sozinha quando os motoristas abrem, arrancam ou terminam.`} />

      <div className="flex flex-wrap items-end gap-3">
        <Input type="date" className="w-44" aria-label="Dia" value={dia} onChange={(e) => filtro('dia', e.target.value === hojeEmLuanda() ? null : e.target.value)} />
        <Select value={estado} onValueChange={(v) => filtro('estado', v)}>
          <SelectTrigger className="w-44" aria-label="Estado">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODOS}>Todos os estados</SelectItem>
            {Object.entries(ESTADOS_VIAGEM).map(([valor, e]) => (
              <SelectItem key={valor} value={valor}>
                {e.rotulo}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <Select value={tipo} onValueChange={(v) => filtro('tipo', v)}>
          <SelectTrigger className="w-36" aria-label="Tipo">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODOS}>Ida e regresso</SelectItem>
            {Object.entries(TIPOS_VIAGEM).map(([valor, rotulo]) => (
              <SelectItem key={valor} value={valor}>
                {rotulo}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </div>

      <EstadoConsulta consulta={{ ...viagens, data: viagens.data?.data }} icone={Bus} vazio="Nenhuma viagem neste dia.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Viagem</TableHead>
                  <TableHead>Motorista</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead>Horas</TableHead>
                  <TableHead>Estudantes</TableHead>
                  <TableHead className="w-10" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((v) => (
                  <TableRow key={v.id} className="relative">
                    <TableCell>
                      <Link to={`/escola/viagens/${v.id}`} className="block font-medium after:absolute after:inset-0">
                        {TIPOS_VIAGEM[v.tipo]} · {v.rota?.nome}
                      </Link>
                      <span className="text-xs text-muted-foreground">
                        {v.turno?.nome} · {v.veiculo?.matricula}
                      </span>
                    </TableCell>
                    <TableCell>{v.motorista?.utilizador.nome}</TableCell>
                    <TableCell>
                      <BadgeEstadoViagem estado={v.estado} />
                    </TableCell>
                    <TableCell className="text-sm">
                      <span className="block">
                        Prevista {hora(v.hora_prevista)} · saiu {hora(v.iniciada_em)}
                      </span>
                      {textoAtraso(v.atraso_minutos) && <span className="text-xs text-amber-700">{textoAtraso(v.atraso_minutos)}</span>}
                    </TableCell>
                    <TableCell className="text-sm">
                      {v.totais && (
                        <>
                          {v.totais.a_bordo} a bordo · {v.totais.embarcados} embarcaram
                          {v.totais.ausentes > 0 && ` · ${v.totais.ausentes} ${v.totais.ausentes === 1 ? 'ausente' : 'ausentes'}`}
                          {v.totais.ocorrencias > 0 && <span className="block text-xs text-amber-700">{v.totais.ocorrencias} {v.totais.ocorrencias === 1 ? 'ocorrência' : 'ocorrências'}</span>}
                        </>
                      )}
                    </TableCell>
                    <TableCell>
                      <ChevronRight className="size-4 text-muted-foreground" />
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>

      {viagens.data && <Paginacao meta={viagens.data.meta} aoMudar={setPagina} />}
    </div>
  )
}
