import { ChevronRight, Plus, Users } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo, CampoLivre } from '@/components/Campo'
import { DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { type NovoEstudante, useRegistarEstudante } from '@/familia/hooks'
import { useEstudantesACargo } from '@/ligacoes/hooks'
import { NovoPedido } from '@/ligacoes/NovoPedido'
import { ApiError } from '@/lib/api'
import { iniciais } from '@/lib/formatos'
import type { EstudanteACargo } from '@/lib/tipos'

const VAZIO: NovoEstudante = { nome: '', data_nascimento: '', sexo: '', endereco: '', parentesco: '' }

function CartaoEstudante({ e }: { e: EstudanteACargo }) {
  const m = e.matricula
  return (
    <Link to={`/encarregado/estudantes/${e.perfil.id}`} className="block">
      <Card className="flex-row items-center gap-4 p-4 transition-colors hover:bg-muted/50">
        <span className="grid size-10 shrink-0 place-items-center rounded-full bg-primary text-sm font-semibold text-primary-foreground">{iniciais(e.utilizador.nome)}</span>
        <div className="grid flex-1 gap-0.5">
          <span className="flex flex-wrap items-center gap-2 font-medium">
            {e.utilizador.nome}
            {e.parentesco && <span className="text-sm font-normal text-muted-foreground">({e.parentesco})</span>}
            {!e.tem_login && <Badge variant="outline">sem conta própria</Badge>}
          </span>
          <span className="text-sm text-muted-foreground">
            {m
              ? [m.escola.nome, m.rota?.nome, m.paragem && `paragem ${m.paragem.nome}`, m.turno?.nome].filter(Boolean).join(' · ')
              : 'Ainda sem matrícula no transporte de uma escola.'}
          </span>
          {e.utilizador.username && <span className="text-xs text-muted-foreground">@{e.utilizador.username}</span>}
        </div>
        <ChevronRight className="size-4 text-muted-foreground" />
      </Card>
    </Link>
  )
}

export function Estudantes() {
  const estudantes = useEstudantesACargo()
  const registar = useRegistarEstudante()
  const [aberto, setAberto] = useState(false)
  const [dados, setDados] = useState(VAZIO)
  const erro = registar.error instanceof ApiError ? registar.error : null
  const mudar = (campo: keyof NovoEstudante) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))

  function abrir() {
    registar.reset()
    setDados(VAZIO)
    setAberto(true)
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Os meus estudantes"
        descricao="Acompanhe a viagem, o histórico e avise as ausências de cada um."
        accoes={
          <>
            <Button variant="outline" onClick={abrir}>
              <Plus /> Registar estudante sem conta
            </Button>
            <NovoPedido />
          </>
        }
      />

      <EstadoConsulta
        consulta={estudantes}
        icone={Users}
        vazio={
          <>
            Ainda não tem estudantes a cargo.
            <br />
            Registe um filho que não tem conta, ou peça a ligação a um estudante que já tem.
          </>
        }
      >
        {(lista) => (
          <div className="grid gap-3">
            {lista.map((e) => (
              <CartaoEstudante key={e.ligacao_id} e={e} />
            ))}
          </div>
        )}
      </EstadoConsulta>

      <DialogoFormulario
        aberto={aberto}
        aoMudar={setAberto}
        titulo="Registar estudante sem conta"
        descricao="Para crianças sem email nem telemóvel: fica a seu cargo e não inicia sessão. Depois peça a matrícula numa escola."
        erro={registar.error}
        aGuardar={registar.isPending}
        rotuloGuardar="Registar"
        largo
        aoSubmeter={() =>
          registar.mutate(dados, {
            onSuccess: (r) => {
              toast.success(`${r.data.utilizador.nome} registado.`, {
                description: r.data.utilizador.username ? `A escola encontra-o por @${r.data.utilizador.username}.` : undefined,
              })
              setAberto(false)
            },
          })
        }
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Campo rotulo="Nome completo" className="sm:col-span-2" value={dados.nome} onChange={mudar('nome')} erro={erro?.campo('nome')} />
          <Campo rotulo="Data de nascimento" type="date" value={dados.data_nascimento} onChange={mudar('data_nascimento')} erro={erro?.campo('data_nascimento')} />
          <CampoLivre rotulo="Sexo" erro={erro?.campo('sexo')}>
            <Select value={dados.sexo} onValueChange={(v) => setDados((d) => ({ ...d, sexo: v }))}>
              <SelectTrigger className="w-full" aria-label="Sexo">
                <SelectValue placeholder="Escolher" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="F">Feminino</SelectItem>
                <SelectItem value="M">Masculino</SelectItem>
              </SelectContent>
            </Select>
          </CampoLivre>
          <Campo rotulo="Parentesco (opcional)" placeholder="ex.: filho, sobrinha" value={dados.parentesco} onChange={mudar('parentesco')} erro={erro?.campo('parentesco')} />
          <Campo rotulo="Morada (opcional)" value={dados.endereco} onChange={mudar('endereco')} erro={erro?.campo('endereco')} />
        </div>
      </DialogoFormulario>
    </div>
  )
}
