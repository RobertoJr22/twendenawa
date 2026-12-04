import { History } from 'lucide-react'
import { useState } from 'react'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Paginacao } from '@/components/Paginacao'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { formatarDia } from '@/lib/formatos'
import { hora, TIPOS_VIAGEM } from '@/viagens/apresentacao'
import { BadgeSituacao } from '@/viagens/Badges'
import { type Alvo, useHistoricoDaFamilia } from './hooks'

/** Viagens do estudante, das mais recentes para as mais antigas: embarques, entregas e faltas. */
export function HistoricoDoEstudante({ alvo }: { alvo: Alvo }) {
  const [pagina, setPagina] = useState(1)
  const historico = useHistoricoDaFamilia(alvo, pagina)

  return (
    <div className="grid gap-4">
      <EstadoConsulta consulta={{ ...historico, data: historico.data?.data }} icone={History} vazio="Ainda não há viagens registadas.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Dia</TableHead>
                  <TableHead>Viagem</TableHead>
                  <TableHead>Situação</TableHead>
                  <TableHead>Embarcou</TableHead>
                  <TableHead>Entregue</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((e) => (
                  <TableRow key={e.id}>
                    <TableCell>{formatarDia(e.viagem.dia)}</TableCell>
                    <TableCell>
                      <span className="block font-medium">
                        {TIPOS_VIAGEM[e.viagem.tipo]} · {e.viagem.rota?.nome}
                      </span>
                      <span className="text-xs text-muted-foreground">
                        {[e.paragem && `Paragem ${e.paragem.nome}`, e.viagem.motorista?.utilizador.nome].filter(Boolean).join(' · ')}
                      </span>
                    </TableCell>
                    <TableCell>
                      <BadgeSituacao situacao={e.situacao} />
                    </TableCell>
                    <TableCell>{hora(e.embarcou_em)}</TableCell>
                    <TableCell>{hora(e.desembarcou_em)}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>
      {historico.data && <Paginacao meta={historico.data.meta} aoMudar={setPagina} />}
    </div>
  )
}
