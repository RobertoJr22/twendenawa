import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { History } from 'lucide-react'
import { useState } from 'react'
import { Cabecalho } from '@/components/Cabecalho'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Paginacao } from '@/components/Paginacao'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { api } from '@/lib/api'
import { formatarDia } from '@/lib/formatos'
import type { Paginado, Viagem } from '@/lib/tipos'
import { hora, textoAtraso, TIPOS_VIAGEM } from '@/viagens/apresentacao'
import { BadgeEstadoViagem } from '@/viagens/Badges'
import { CHAVE_MOTORISTA } from '@/viagens/motorista'

export function Historico() {
  const [pagina, setPagina] = useState(1)
  const viagens = useQuery({
    queryKey: [...CHAVE_MOTORISTA, 'viagens', pagina],
    queryFn: () => api.get<Paginado<Viagem>>('/motorista/viagens', { page: pagina }),
    placeholderData: keepPreviousData,
  })

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Histórico" descricao="As suas viagens, das mais recentes para as mais antigas." />

      <EstadoConsulta consulta={{ ...viagens, data: viagens.data?.data }} icone={History} vazio="Ainda não fez nenhuma viagem.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Dia</TableHead>
                  <TableHead>Viagem</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead>Horas</TableHead>
                  <TableHead>Estudantes</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((v) => (
                  <TableRow key={v.id}>
                    <TableCell>{formatarDia(v.dia)}</TableCell>
                    <TableCell>
                      <span className="block font-medium">
                        {TIPOS_VIAGEM[v.tipo]} · {v.rota?.nome}
                      </span>
                      <span className="text-xs text-muted-foreground">
                        {v.escola?.nome} · {v.turno?.nome} · {v.veiculo?.matricula}
                      </span>
                    </TableCell>
                    <TableCell>
                      <BadgeEstadoViagem estado={v.estado} />
                    </TableCell>
                    <TableCell className="text-sm">
                      <span className="block">
                        {hora(v.iniciada_em)} – {hora(v.terminada_em)}
                      </span>
                      {textoAtraso(v.atraso_minutos) && <span className="text-xs text-amber-700">{textoAtraso(v.atraso_minutos)}</span>}
                    </TableCell>
                    <TableCell className="text-sm">
                      {v.totais && (
                        <>
                          {v.totais.embarcados} transportados
                          {v.totais.ausentes > 0 && ` · ${v.totais.ausentes} ${v.totais.ausentes === 1 ? 'ausente' : 'ausentes'}`}
                          {v.totais.ocorrencias > 0 && ` · ${v.totais.ocorrencias} ${v.totais.ocorrencias === 1 ? 'ocorrência' : 'ocorrências'}`}
                        </>
                      )}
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
