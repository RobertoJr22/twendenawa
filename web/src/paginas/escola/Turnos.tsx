import { Clock, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useDaEscola, useGravarNaEscola } from '@/escola/hooks'
import { ApiError } from '@/lib/api'
import type { Turno } from '@/lib/tipos'

const VAZIO = { nome: '', hora_ida: '07:00', hora_regresso: '13:00', ativo: true }

export function Turnos() {
  const turnos = useDaEscola<Turno[]>('turnos')
  const { criar, editar, apagar } = useGravarNaEscola<Turno>('turnos')
  const [aEditar, setAEditar] = useState<Turno | 'novo' | null>(null)
  const [aApagar, setAApagar] = useState<Turno | null>(null)
  const [dados, setDados] = useState(VAZIO)

  const gravar = aEditar === 'novo' ? criar : editar
  const erro = gravar.error instanceof ApiError ? gravar.error : null

  function abrir(turno: Turno | 'novo') {
    criar.reset()
    editar.reset()
    setDados(turno === 'novo' ? VAZIO : { nome: turno.nome, hora_ida: turno.hora_ida, hora_regresso: turno.hora_regresso, ativo: turno.ativo })
    setAEditar(turno)
  }

  function guardar() {
    const fim = { onSuccess: () => (toast.success('Turno guardado.'), setAEditar(null)) }
    if (aEditar === 'novo') criar.mutate(dados, fim)
    else if (aEditar) editar.mutate({ id: aEditar.id, dados }, fim)
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Turnos"
        descricao="As horas de ida e de regresso de cada turno. O motorista só pode iniciar a viagem perto da hora."
        accoes={
          <Button onClick={() => abrir('novo')}>
            <Plus /> Novo turno
          </Button>
        }
      />

      <EstadoConsulta consulta={turnos} icone={Clock} vazio="Ainda não criou turnos. Comece por um, por exemplo Manhã.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Nome</TableHead>
                  <TableHead>Ida</TableHead>
                  <TableHead>Regresso</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="w-24" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((t) => (
                  <TableRow key={t.id}>
                    <TableCell className="font-medium">{t.nome}</TableCell>
                    <TableCell>{t.hora_ida}</TableCell>
                    <TableCell>{t.hora_regresso}</TableCell>
                    <TableCell>{t.ativo ? <Badge variant="secondary">Activo</Badge> : <Badge variant="outline">Inactivo</Badge>}</TableCell>
                    <TableCell className="text-right">
                      <Button variant="ghost" size="icon-sm" aria-label={`Editar ${t.nome}`} onClick={() => abrir(t)}>
                        <Pencil />
                      </Button>
                      <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`Apagar ${t.nome}`}
                        onClick={() => {
                          apagar.reset()
                          setAApagar(t)
                        }}
                      >
                        <Trash2 />
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>

      <DialogoFormulario
        aberto={aEditar !== null}
        aoMudar={(v) => !v && setAEditar(null)}
        titulo={aEditar === 'novo' ? 'Novo turno' : 'Editar turno'}
        erro={gravar.error}
        aGuardar={gravar.isPending}
        aoSubmeter={guardar}
      >
        <Campo rotulo="Nome" placeholder="Manhã" value={dados.nome} onChange={(e) => setDados({ ...dados, nome: e.target.value })} erro={erro?.campo('nome')} />
        <div className="grid grid-cols-2 gap-4">
          <Campo rotulo="Hora de ida" type="time" value={dados.hora_ida} onChange={(e) => setDados({ ...dados, hora_ida: e.target.value })} erro={erro?.campo('hora_ida')} />
          <Campo
            rotulo="Hora de regresso"
            type="time"
            value={dados.hora_regresso}
            onChange={(e) => setDados({ ...dados, hora_regresso: e.target.value })}
            erro={erro?.campo('hora_regresso')}
          />
        </div>
        <div className="flex items-center gap-2">
          <Switch id="turno-activo" checked={dados.ativo} onCheckedChange={(v) => setDados({ ...dados, ativo: v })} />
          <Label htmlFor="turno-activo">Activo (aparece nas matrículas e atribuições)</Label>
        </div>
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aApagar !== null}
        aoMudar={(v) => !v && setAApagar(null)}
        titulo={`Apagar o turno ${aApagar?.nome}?`}
        descricao="Se o turno já foi usado, a API não deixa apagar: nesse caso desactive-o."
        erro={apagar.error}
        aExecutar={apagar.isPending}
        aoConfirmar={() => aApagar && apagar.mutate(aApagar.id, { onSuccess: () => (toast.success('Turno apagado.'), setAApagar(null)) })}
      />
    </div>
  )
}
