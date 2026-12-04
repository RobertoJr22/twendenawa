import { Route, ShieldCheck } from 'lucide-react'
import { Link } from 'react-router'
import { Cabecalho } from '@/components/Cabecalho'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useDaEscola } from '@/escola/hooks'
import { NovoPedido } from '@/ligacoes/NovoPedido'
import { formatarDia } from '@/lib/formatos'
import type { MotoristaDaEscola, Rota, Turno, Veiculo } from '@/lib/tipos'

const DIA = 86_400_000

function Carta({ m }: { m: MotoristaDaEscola }) {
  if (!m.carta_validade) return <span className="text-muted-foreground">—</span>
  const dias = Math.ceil((new Date(`${m.carta_validade}T23:59:59`).getTime() - Date.now()) / DIA)
  return (
    <span className="flex flex-wrap items-center gap-1">
      {formatarDia(m.carta_validade)}
      {m.carta_expirada ? <Badge variant="destructive">Expirada</Badge> : dias <= 30 && <Badge className="border-transparent bg-amber-100 text-amber-900">Expira em {dias} dias</Badge>}
    </span>
  )
}

export function Motoristas() {
  const motoristas = useDaEscola<MotoristaDaEscola[]>('motoristas')
  const veiculos = useDaEscola<Veiculo[]>('veiculos')
  const rotas = useDaEscola<Rota[]>('rotas')
  const turnos = useDaEscola<Turno[]>('turnos')

  const nome = <T extends { id: number }>(lista: T[] | undefined, id: number, campo: (x: T) => string) => {
    const item = lista?.find((x) => x.id === id)
    return item ? campo(item) : '…'
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Motoristas"
        descricao="Motoristas ligados à escola. Para convidar um motorista, peça-lhe o @username."
        accoes={<NovoPedido />}
      />

      <EstadoConsulta
        consulta={motoristas}
        icone={ShieldCheck}
        vazio={
          <>
            Ainda não tem motoristas ligados.{' '}
            <Link to="/ligacoes?ver=enviados" className="text-primary hover:underline">
              Ver convites enviados
            </Link>
          </>
        }
      >
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Motorista</TableHead>
                  <TableHead>Telefone</TableHead>
                  <TableHead>Carta</TableHead>
                  <TableHead>Atribuição</TableHead>
                  <TableHead className="w-28" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((m) => (
                  <TableRow key={m.ligacao_id}>
                    <TableCell>
                      <span className="block font-medium">{m.utilizador.nome}</span>
                      <span className="text-xs text-muted-foreground">@{m.utilizador.username}</span>
                    </TableCell>
                    <TableCell>{m.telefone ?? '—'}</TableCell>
                    <TableCell>
                      <Carta m={m} />
                    </TableCell>
                    <TableCell>
                      {m.atribuicao ? (
                        <span className="text-sm">
                          {nome(veiculos.data, m.atribuicao.veiculo_id, (v) => v.matricula)} · {nome(rotas.data, m.atribuicao.rota_id, (r) => r.nome)} ·{' '}
                          {nome(turnos.data, m.atribuicao.turno_id, (t) => t.nome)}
                        </span>
                      ) : (
                        <span className="text-sm text-muted-foreground">Sem atribuição</span>
                      )}
                    </TableCell>
                    <TableCell className="text-right">
                      {!m.atribuicao && !m.carta_expirada && (
                        <Button variant="outline" size="sm" asChild>
                          <Link to={`/escola/atribuicoes?motorista=${m.motorista_id}`}>
                            <Route /> Atribuir
                          </Link>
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
    </div>
  )
}
