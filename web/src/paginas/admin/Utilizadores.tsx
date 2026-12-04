import { Power, PowerOff, Users } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { useUtilizador } from '@/auth/AuthProvider'
import { BadgeAtivo, FiltroEstado, Pesquisa } from '@/admin/componentes'
import { filtroAtivo, PAPEIS, TODOS, useEstadoUtilizador, useUtilizadoresAdmin } from '@/admin/hooks'
import { Cabecalho } from '@/components/Cabecalho'
import { DialogoConfirmar } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Paginacao } from '@/components/Paginacao'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useAdiado } from '@/ligacoes/hooks'
import { formatarDia } from '@/lib/formatos'
import type { Utilizador } from '@/lib/tipos'

export function Utilizadores() {
  const eu = useUtilizador()
  const [pesquisa, setPesquisa] = useState('')
  const [papel, setPapel] = useState(TODOS)
  const [estado, setEstado] = useState(TODOS)
  const [pagina, setPagina] = useState(1)
  const termo = useAdiado(pesquisa.trim())
  const utilizadores = useUtilizadoresAdmin({ page: pagina, pesquisa: termo || undefined, papel: papel === TODOS ? undefined : papel, ativo: filtroAtivo(estado) })
  const alterar = useEstadoUtilizador()
  const [aAlterar, setAAlterar] = useState<Utilizador | null>(null)

  const filtro = (definir: (v: string) => void) => (v: string) => {
    definir(v)
    setPagina(1)
  }

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Utilizadores" descricao="Todas as contas da plataforma. Uma conta desactivada perde as sessões abertas e deixa de poder entrar." />

      <div className="flex flex-wrap items-end gap-3">
        <Pesquisa rotulo="Pesquisar utilizador" placeholder="Nome, @username, email ou telefone" valor={pesquisa} aoMudar={filtro(setPesquisa)} />
        <Select value={papel} onValueChange={filtro(setPapel)}>
          <SelectTrigger className="w-44" aria-label="Papel">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODOS}>Todos os papéis</SelectItem>
            {Object.entries(PAPEIS).map(([valor, rotulo]) => (
              <SelectItem key={valor} value={valor}>
                {rotulo}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
        <FiltroEstado valor={estado} aoMudar={filtro(setEstado)} />
      </div>

      <EstadoConsulta consulta={{ ...utilizadores, data: utilizadores.data?.data }} icone={Users} vazio="Nenhum utilizador com estes filtros.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Nome</TableHead>
                  <TableHead>Papel</TableHead>
                  <TableHead>Contacto</TableHead>
                  <TableHead>Desde</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="w-12" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((u) => (
                  <TableRow key={u.id}>
                    <TableCell className="font-medium">
                      <span className="flex flex-wrap items-center gap-2">
                        {u.nome}
                        {u.id === eu.id && <Badge variant="secondary">Eu</Badge>}
                        {!u.pode_iniciar_sessao && u.ativo && <Badge variant="outline">sem login</Badge>}
                      </span>
                      {u.username && <span className="block text-xs font-normal text-muted-foreground">@{u.username}</span>}
                    </TableCell>
                    <TableCell>{u.papel_rotulo}</TableCell>
                    <TableCell>
                      {u.email ?? '—'}
                      {u.telefone && <span className="block text-xs text-muted-foreground">{u.telefone}</span>}
                    </TableCell>
                    <TableCell className="text-muted-foreground">{u.criado_em ? formatarDia(u.criado_em.slice(0, 10)) : '—'}</TableCell>
                    <TableCell>
                      <BadgeAtivo ativo={u.ativo} />
                    </TableCell>
                    <TableCell className="text-right">
                      {u.id !== eu.id && (
                        <Button
                          variant="ghost"
                          size="icon-sm"
                          aria-label={`${u.ativo ? 'Desactivar' : 'Reactivar'} ${u.nome}`}
                          onClick={() => {
                            alterar.reset()
                            setAAlterar(u)
                          }}
                        >
                          {u.ativo ? <PowerOff /> : <Power />}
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
      {utilizadores.data && <Paginacao meta={utilizadores.data.meta} aoMudar={setPagina} />}

      <DialogoConfirmar
        aberto={aAlterar !== null}
        aoMudar={(v) => !v && setAAlterar(null)}
        titulo={aAlterar?.ativo ? `Desactivar a conta de ${aAlterar.nome}?` : `Reactivar a conta de ${aAlterar?.nome}?`}
        descricao={aAlterar?.ativo ? 'A pessoa sai de todas as sessões abertas e deixa de poder entrar até a conta ser reactivada.' : 'A pessoa volta a poder entrar.'}
        rotulo={aAlterar?.ativo ? 'Desactivar' : 'Reactivar'}
        erro={alterar.error}
        aExecutar={alterar.isPending}
        aoConfirmar={() =>
          aAlterar &&
          alterar.mutate(
            { id: aAlterar.id, ativo: !aAlterar.ativo },
            { onSuccess: (r) => (toast.success(r.data.ativo ? `Conta de ${r.data.nome} reactivada.` : `Conta de ${r.data.nome} desactivada.`), setAAlterar(null)) },
          )
        }
      />
    </div>
  )
}
