import { Plus, UserCog, UserMinus } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { useUtilizador } from '@/auth/AuthProvider'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useDaEscola, useGravarNaEscola } from '@/escola/hooks'
import { ApiError } from '@/lib/api'
import type { Gestor } from '@/lib/tipos'

const VAZIO = { nome: '', email: '', telefone: '', cargo: '', password: '' }

export function Gestores() {
  const eu = useUtilizador()
  const gestores = useDaEscola<Gestor[]>('gestores')
  const { criar, apagar } = useGravarNaEscola<Gestor>('gestores')
  const [novo, setNovo] = useState(false)
  const [aRemover, setARemover] = useState<Gestor | null>(null)
  const [dados, setDados] = useState(VAZIO)
  const erro = criar.error instanceof ApiError ? criar.error : null
  const mudar = (campo: keyof typeof VAZIO) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))

  function guardar() {
    const corpo = Object.fromEntries(Object.entries(dados).filter(([, v]) => v.trim() !== ''))
    criar.mutate(corpo, {
      onSuccess: () => {
        toast.success(`Conta criada para ${dados.nome}. Entregue-lhe a senha em mão.`)
        setNovo(false)
      },
    })
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Gestores"
        descricao="Quem gere a escola nesta plataforma. Cada gestor tem a sua conta."
        accoes={
          <Button
            onClick={() => {
              criar.reset()
              setDados(VAZIO)
              setNovo(true)
            }}
          >
            <Plus /> Novo gestor
          </Button>
        }
      />

      <EstadoConsulta consulta={gestores} icone={UserCog} vazio="Sem gestores.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Nome</TableHead>
                  <TableHead>Cargo</TableHead>
                  <TableHead>Email</TableHead>
                  <TableHead>Telefone</TableHead>
                  <TableHead className="w-12" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((g) => (
                  <TableRow key={g.id}>
                    <TableCell className="font-medium">
                      {g.nome} {g.id === eu.id && <Badge variant="secondary">Eu</Badge>}
                    </TableCell>
                    <TableCell>{g.cargo ?? '—'}</TableCell>
                    <TableCell>{g.email}</TableCell>
                    <TableCell>{g.telefone ?? '—'}</TableCell>
                    <TableCell className="text-right">
                      {g.id !== eu.id && (
                        <Button
                          variant="ghost"
                          size="icon-sm"
                          aria-label={`Remover ${g.nome}`}
                          onClick={() => {
                            apagar.reset()
                            setARemover(g)
                          }}
                        >
                          <UserMinus />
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
        titulo="Novo gestor"
        descricao="Cria a conta já ligada a esta escola. A pessoa pode mudar a senha depois de entrar."
        erro={criar.error}
        aGuardar={criar.isPending}
        rotuloGuardar="Criar conta"
        aoSubmeter={guardar}
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Campo rotulo="Nome completo" className="sm:col-span-2" value={dados.nome} onChange={mudar('nome')} erro={erro?.campo('nome')} />
          <Campo rotulo="Email" type="email" value={dados.email} onChange={mudar('email')} erro={erro?.campo('email')} />
          <Campo rotulo="Telefone (opcional)" type="tel" value={dados.telefone} onChange={mudar('telefone')} erro={erro?.campo('telefone')} />
          <Campo rotulo="Cargo (opcional)" placeholder="Director, Secretaria…" value={dados.cargo} onChange={mudar('cargo')} erro={erro?.campo('cargo')} />
          <Campo
            rotulo="Senha inicial"
            type="password"
            autoComplete="new-password"
            value={dados.password}
            onChange={mudar('password')}
            erro={erro?.campo('password')}
            ajuda="Pelo menos 8 caracteres, com letras e números."
          />
        </div>
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aRemover !== null}
        aoMudar={(v) => !v && setARemover(null)}
        titulo={`Remover ${aRemover?.nome}?`}
        descricao="A conta deste gestor é desactivada e deixa de poder entrar."
        rotulo="Remover"
        erro={apagar.error}
        aExecutar={apagar.isPending}
        aoConfirmar={() => aRemover && apagar.mutate(aRemover.id, { onSuccess: () => (toast.success('Gestor removido.'), setARemover(null)) })}
      />
    </div>
  )
}
