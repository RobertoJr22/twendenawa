import { Building2, Pencil, Plus, Power, PowerOff } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { BadgeAtivo, FiltroEstado, Pesquisa } from '@/admin/componentes'
import { type DadosEscola, type DadosGestor, filtroAtivo, TODOS, useEscolasAdmin, useGerirEscolas } from '@/admin/hooks'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Paginacao } from '@/components/Paginacao'
import { type Localizacao, SeletorBairro } from '@/components/SeletorBairro'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Separator } from '@/components/ui/separator'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useAdiado } from '@/ligacoes/hooks'
import { ApiError } from '@/lib/api'
import type { Escola } from '@/lib/tipos'

const ESCOLA_VAZIA = { nome: '', nif: '', email: '', telefone: '', morada: '' }
const GESTOR_VAZIO = { nome: '', email: '', telefone: '', cargo: '', password: '' }
const LOCAL_VAZIO: Localizacao = { municipio_id: '', distrito_id: '', bairro_id: '' }

type Formulario = { modo: 'nova' } | { modo: 'editar'; escola: Escola }

/** Campos vazios do formulário → null/ausente, como a API espera. */
function corpoEscola(dados: typeof ESCOLA_VAZIA, local: Localizacao): DadosEscola {
  return {
    nome: dados.nome,
    nif: dados.nif.trim() || null,
    email: dados.email.trim() || null,
    telefone: dados.telefone,
    morada: dados.morada.trim() || null,
    ...(local.bairro_id ? { bairro_id: Number(local.bairro_id) } : {}),
  }
}

export function Escolas() {
  const [pesquisa, setPesquisa] = useState('')
  const [estado, setEstado] = useState(TODOS)
  const [pagina, setPagina] = useState(1)
  const termo = useAdiado(pesquisa.trim())
  const escolas = useEscolasAdmin({ page: pagina, pesquisa: termo || undefined, ativo: filtroAtivo(estado) })
  const { criar, editar, alterarEstado } = useGerirEscolas()

  const [formulario, setFormulario] = useState<Formulario | null>(null)
  const [dados, setDados] = useState(ESCOLA_VAZIA)
  const [gestor, setGestor] = useState(GESTOR_VAZIO)
  const [local, setLocal] = useState(LOCAL_VAZIO)
  const [aAlterar, setAAlterar] = useState<Escola | null>(null)

  const gravar = formulario?.modo === 'editar' ? editar : criar
  const erro = gravar.error instanceof ApiError ? gravar.error : null
  const mudar = (campo: keyof typeof ESCOLA_VAZIA) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))
  const mudarGestor = (campo: keyof typeof GESTOR_VAZIO) => (e: { target: { value: string } }) => setGestor((g) => ({ ...g, [campo]: e.target.value }))

  function nova() {
    criar.reset()
    setDados(ESCOLA_VAZIA)
    setGestor(GESTOR_VAZIO)
    setLocal(LOCAL_VAZIO)
    setFormulario({ modo: 'nova' })
  }

  function abrirEdicao(e: Escola) {
    editar.reset()
    setDados({ nome: e.nome, nif: e.nif ?? '', email: e.email ?? '', telefone: e.telefone ?? '', morada: e.morada ?? '' })
    setLocal(
      e.localizacao
        ? { municipio_id: String(e.localizacao.municipio.id), distrito_id: String(e.localizacao.distrito.id), bairro_id: String(e.localizacao.bairro.id) }
        : LOCAL_VAZIO,
    )
    setFormulario({ modo: 'editar', escola: e })
  }

  function guardar() {
    const escola = corpoEscola(dados, local)
    if (formulario?.modo === 'editar') {
      editar.mutate({ id: formulario.escola.id, dados: escola }, { onSuccess: () => (toast.success('Dados da escola guardados.'), setFormulario(null)) })
      return
    }
    const g = Object.fromEntries(Object.entries(gestor).filter(([, v]) => v.trim() !== '')) as unknown as DadosGestor
    criar.mutate(
      { ...escola, gestor: g },
      {
        onSuccess: () => {
          toast.success(`${dados.nome} criada.`, { description: `${gestor.nome} já pode entrar com ${gestor.email}. Entregue-lhe a senha em mão.` })
          setFormulario(null)
        },
      },
    )
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Escolas"
        descricao="As escolas que usam a plataforma. Cada escola é criada com o seu primeiro gestor."
        accoes={
          <Button onClick={nova}>
            <Plus /> Nova escola
          </Button>
        }
      />

      <div className="flex flex-wrap items-end gap-3">
        <Pesquisa
          rotulo="Pesquisar escola"
          placeholder="Nome, email ou bairro"
          valor={pesquisa}
          aoMudar={(v) => {
            setPesquisa(v)
            setPagina(1)
          }}
        />
        <FiltroEstado
          valor={estado}
          aoMudar={(v) => {
            setEstado(v)
            setPagina(1)
          }}
        />
      </div>

      <EstadoConsulta consulta={{ ...escolas, data: escolas.data?.data }} icone={Building2} vazio={termo || estado !== TODOS ? 'Nenhuma escola com estes filtros.' : 'Ainda não há escolas.'}>
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Escola</TableHead>
                  <TableHead>Localização</TableHead>
                  <TableHead>Contacto</TableHead>
                  <TableHead className="text-right">Rotas · turnos · veículos</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="w-20" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((e) => (
                  <TableRow key={e.id}>
                    <TableCell className="font-medium">
                      {e.nome}
                      {e.nif && <span className="block text-xs font-normal text-muted-foreground">NIF {e.nif}</span>}
                    </TableCell>
                    <TableCell className="text-muted-foreground">{e.localizacao ? `${e.localizacao.bairro.nome}, ${e.localizacao.municipio.nome}` : '—'}</TableCell>
                    <TableCell>
                      {e.telefone ?? '—'}
                      {e.email && <span className="block text-xs text-muted-foreground">{e.email}</span>}
                    </TableCell>
                    <TableCell className="text-right tabular-nums">{e.totais ? `${e.totais.rotas} · ${e.totais.turnos} · ${e.totais.veiculos}` : '—'}</TableCell>
                    <TableCell>
                      <BadgeAtivo ativo={e.ativo} />
                    </TableCell>
                    <TableCell className="text-right whitespace-nowrap">
                      <Button variant="ghost" size="icon-sm" aria-label={`Editar ${e.nome}`} onClick={() => abrirEdicao(e)}>
                        <Pencil />
                      </Button>
                      <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`${e.ativo ? 'Desactivar' : 'Reactivar'} ${e.nome}`}
                        onClick={() => {
                          alterarEstado.reset()
                          setAAlterar(e)
                        }}
                      >
                        {e.ativo ? <PowerOff /> : <Power />}
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>
      {escolas.data && <Paginacao meta={escolas.data.meta} aoMudar={setPagina} />}

      <DialogoFormulario
        aberto={formulario !== null}
        aoMudar={(v) => !v && setFormulario(null)}
        titulo={formulario?.modo === 'editar' ? `Editar ${formulario.escola.nome}` : 'Nova escola'}
        erro={gravar.error}
        aGuardar={gravar.isPending}
        rotuloGuardar={formulario?.modo === 'editar' ? 'Guardar' : 'Criar escola'}
        aoSubmeter={guardar}
        largo
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Campo rotulo="Nome da escola" className="sm:col-span-2" value={dados.nome} onChange={mudar('nome')} erro={erro?.campo('nome')} />
          <Campo rotulo="Telefone" type="tel" placeholder="+244 9XX XXX XXX" value={dados.telefone} onChange={mudar('telefone')} erro={erro?.campo('telefone')} />
          <Campo rotulo="Email (opcional)" type="email" value={dados.email} onChange={mudar('email')} erro={erro?.campo('email')} />
          <Campo rotulo="NIF (opcional)" value={dados.nif} onChange={mudar('nif')} erro={erro?.campo('nif')} />
          <Campo rotulo="Morada (opcional)" value={dados.morada} onChange={mudar('morada')} erro={erro?.campo('morada')} />
        </div>
        <SeletorBairro valor={local} aoMudar={setLocal} erro={erro?.campo('bairro_id')} />

        {formulario?.modo === 'nova' && (
          <>
            <Separator />
            <div className="grid gap-1">
              <h3 className="text-sm font-semibold">Primeiro gestor</h3>
              <p className="text-sm text-muted-foreground">A conta de quem vai gerir a escola. Depois pode acrescentar outros gestores.</p>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <Campo rotulo="Nome do gestor" className="sm:col-span-2" value={gestor.nome} onChange={mudarGestor('nome')} erro={erro?.campo('gestor.nome')} />
              <Campo rotulo="Email do gestor" type="email" value={gestor.email} onChange={mudarGestor('email')} erro={erro?.campo('gestor.email')} />
              <Campo rotulo="Telefone do gestor (opcional)" type="tel" value={gestor.telefone} onChange={mudarGestor('telefone')} erro={erro?.campo('gestor.telefone')} />
              <Campo rotulo="Cargo (opcional)" placeholder="Director, Secretaria…" value={gestor.cargo} onChange={mudarGestor('cargo')} erro={erro?.campo('gestor.cargo')} />
              <Campo
                rotulo="Senha inicial"
                type="password"
                autoComplete="new-password"
                value={gestor.password}
                onChange={mudarGestor('password')}
                erro={erro?.campo('gestor.password')}
                ajuda="Pelo menos 8 caracteres, com letras e números."
              />
            </div>
          </>
        )}
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aAlterar !== null}
        aoMudar={(v) => !v && setAAlterar(null)}
        titulo={aAlterar?.ativo ? `Desactivar ${aAlterar.nome}?` : `Reactivar ${aAlterar?.nome}?`}
        descricao={
          aAlterar?.ativo
            ? 'Os gestores da escola deixam de poder entrar. Os dados ficam guardados e a escola pode ser reactivada.'
            : 'A escola e os seus gestores voltam a ter acesso.'
        }
        rotulo={aAlterar?.ativo ? 'Desactivar' : 'Reactivar'}
        erro={alterarEstado.error}
        aExecutar={alterarEstado.isPending}
        aoConfirmar={() =>
          aAlterar &&
          alterarEstado.mutate(
            { id: aAlterar.id, ativo: !aAlterar.ativo },
            { onSuccess: (r) => (toast.success(r.data.ativo ? `${r.data.nome} reactivada.` : `${r.data.nome} desactivada.`), setAAlterar(null)) },
          )
        }
      />
    </div>
  )
}
