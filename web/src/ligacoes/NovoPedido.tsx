import { Building2, Search, UserPlus, UserRound } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { useUtilizador } from '@/auth/AuthProvider'
import { Campo, CampoLivre } from '@/components/Campo'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { ApiError, mensagemDeErro } from '@/lib/api'
import { cn } from '@/lib/utils'
import { type OpcaoPedido, PEDIDOS_POR_PAPEL } from './apresentacao'
import {
  type DadosTransporte,
  useEstudantesACargo,
  usePedirLigacao,
  usePesquisaEscolas,
  usePesquisaUtilizadores,
} from './hooks'
import { SeletorTransporte, transporteParaEnviar } from './SeletorTransporte'

interface Escolhido {
  id: number
  nome: string
  detalhe: string
  username?: string | null
}

function Resultado({ item, icone: Icone, aoEscolher }: { item: Escolhido; icone: typeof UserRound; aoEscolher: () => void }) {
  return (
    <li>
      <button type="button" onClick={aoEscolher} className="flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-muted">
        <Icone className="size-4 text-muted-foreground" />
        <span className="grid">
          <span className="text-sm font-medium">{item.nome}</span>
          <span className="text-xs text-muted-foreground">{item.detalhe}</span>
        </span>
      </button>
    </li>
  )
}

/** Procura o outro lado: utilizador por username ou escola por nome. */
function ProcurarAlvo({ opcao, escolhido, aoEscolher, erro }: { opcao: OpcaoPedido; escolhido: Escolhido | null; aoEscolher: (e: Escolhido | null) => void; erro?: string }) {
  const [termo, setTermo] = useState('')
  const porUtilizador = opcao.alvo === 'utilizador'
  const utilizadores = usePesquisaUtilizadores(porUtilizador ? termo : '', opcao.papelAlvo)
  const escolas = usePesquisaEscolas(porUtilizador ? '' : termo)
  const pesquisa = porUtilizador ? utilizadores : escolas
  const curto = termo.trim().replace(/^@/, '').length < 3

  const resultados: Escolhido[] = porUtilizador
    ? (utilizadores.data ?? []).map((u) => ({ id: u.id, nome: u.nome, detalhe: `@${u.username} · ${u.papel_rotulo}`, username: u.username }))
    : (escolas.data ?? []).map((e) => ({ id: e.id, nome: e.nome, detalhe: e.telefone ?? 'Escola' }))

  const rotulo = porUtilizador ? `Nome de utilizador do ${opcao.papelAlvo}` : 'Escola'

  if (escolhido) {
    return (
      <CampoLivre rotulo={rotulo} erro={erro}>
        <div className="flex items-center gap-3 rounded-lg border bg-muted/50 px-3 py-2">
          {porUtilizador ? <UserRound className="size-4" /> : <Building2 className="size-4" />}
          <span className="grid flex-1">
            <span className="text-sm font-medium">{escolhido.nome}</span>
            <span className="text-xs text-muted-foreground">{escolhido.detalhe}</span>
          </span>
          <Button type="button" variant="ghost" size="sm" onClick={() => aoEscolher(null)}>
            Mudar
          </Button>
        </div>
      </CampoLivre>
    )
  }

  return (
    <CampoLivre rotulo={rotulo} erro={erro}>
      <div className="relative">
        <Search className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
        <Input
          autoFocus
          className="pl-8"
          placeholder={porUtilizador ? '@username' : 'Nome da escola'}
          value={termo}
          onChange={(e) => setTermo(e.target.value)}
          aria-label={rotulo}
        />
      </div>
      <div className="rounded-lg border">
        {curto ? (
          <p className="px-3 py-3 text-sm text-muted-foreground">Escreva pelo menos 3 letras.</p>
        ) : pesquisa.isFetching && resultados.length === 0 ? (
          <p className="px-3 py-3 text-sm text-muted-foreground">A procurar…</p>
        ) : resultados.length === 0 ? (
          <p className="px-3 py-3 text-sm text-muted-foreground">
            {porUtilizador ? 'Ninguém com esse nome de utilizador. Peça-lhe o @username exacto.' : 'Nenhuma escola com esse nome.'}
          </p>
        ) : (
          <ul className="max-h-56 divide-y overflow-y-auto">
            {resultados.map((r) => (
              <Resultado key={r.id} item={r} icone={porUtilizador ? UserRound : Building2} aoEscolher={() => aoEscolher(r)} />
            ))}
          </ul>
        )}
      </div>
    </CampoLivre>
  )
}

function Formulario({ opcao, aoTerminar }: { opcao: OpcaoPedido; aoTerminar: () => void }) {
  const { escola } = useUtilizador()
  const pedir = usePedirLigacao()
  const estudantes = useEstudantesACargo(!!opcao.comEstudanteACargo)
  const [alvo, setAlvo] = useState<Escolhido | null>(null)
  const [parentesco, setParentesco] = useState('')
  const [estudante, setEstudante] = useState('')
  const [transporte, setTransporte] = useState<DadosTransporte>({})

  const erro = pedir.error instanceof ApiError ? pedir.error : null
  const erroGeral = pedir.error && !(erro?.status === 422) ? mensagemDeErro(pedir.error) : null
  const pronto = !!alvo && (!opcao.comEstudanteACargo || !!estudante)

  function enviar() {
    if (!alvo) return
    pedir.mutate(
      {
        tipo: opcao.tipo,
        ...(opcao.alvo === 'escola' ? { escola_id: alvo.id } : { username: alvo.username ?? undefined }),
        ...(opcao.comEstudanteACargo ? { username: estudante } : {}),
        ...(opcao.comParentesco && parentesco.trim() ? { parentesco: parentesco.trim() } : {}),
        ...(opcao.comTransporte ? transporteParaEnviar(transporte) : {}),
      },
      {
        onSuccess: () => {
          toast.success(`Pedido enviado a ${alvo.nome}.`)
          aoTerminar()
        },
      },
    )
  }

  return (
    <div className="grid gap-4">
      {erroGeral && (
        <Alert variant="destructive">
          <AlertDescription>{erroGeral}</AlertDescription>
        </Alert>
      )}

      {opcao.comEstudanteACargo && (
        <CampoLivre rotulo="Estudante" erro={erro?.campo('username')}>
          <Select value={estudante} onValueChange={setEstudante}>
            <SelectTrigger className="w-full">
              <SelectValue placeholder={estudantes.isPending ? 'A carregar…' : 'Escolha o estudante'} />
            </SelectTrigger>
            <SelectContent>
              {estudantes.data?.map((e) => (
                <SelectItem key={e.ligacao_id} value={e.utilizador.username ?? ''} disabled={!e.utilizador.username}>
                  {e.utilizador.nome}
                  {e.matricula && ` (já matriculado em ${e.matricula.escola.nome})`}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          {estudantes.data?.length === 0 && <p className="text-sm text-muted-foreground">Ainda não tem estudantes a seu cargo.</p>}
        </CampoLivre>
      )}

      <ProcurarAlvo
        opcao={opcao}
        escolhido={alvo}
        aoEscolher={setAlvo}
        erro={erro?.campo(opcao.alvo === 'escola' ? 'escola_id' : 'username')}
      />

      {opcao.comParentesco && (
        <Campo
          rotulo="Parentesco (opcional)"
          placeholder="Mãe, pai, tio, avó…"
          maxLength={30}
          value={parentesco}
          onChange={(e) => setParentesco(e.target.value)}
          erro={erro?.campo('parentesco')}
        />
      )}

      {opcao.comTransporte && escola && (
        <div className="grid gap-2">
          <p className="text-sm text-muted-foreground">Transporte (opcional, pode definir depois):</p>
          <SeletorTransporte
            escolaId={escola.id}
            valor={transporte}
            aoMudar={setTransporte}
            erros={{ rota_id: erro?.campo('rota_id'), paragem_id: erro?.campo('paragem_id'), turno_id: erro?.campo('turno_id') }}
          />
        </div>
      )}

      <DialogFooter>
        <DialogClose asChild>
          <Button variant="outline">Fechar</Button>
        </DialogClose>
        <Button onClick={enviar} disabled={!pronto || pedir.isPending}>
          {pedir.isPending ? 'A enviar…' : 'Enviar pedido'}
        </Button>
      </DialogFooter>
    </div>
  )
}

export function NovoPedido() {
  const { papel } = useUtilizador()
  const opcoes = PEDIDOS_POR_PAPEL[papel] ?? []
  const [aberto, setAberto] = useState(false)
  const [escolhida, setEscolhida] = useState<OpcaoPedido | null>(opcoes.length === 1 ? opcoes[0] : null)

  if (opcoes.length === 0) return null

  return (
    <Dialog
      open={aberto}
      onOpenChange={(v) => {
        setAberto(v)
        if (!v) setEscolhida(opcoes.length === 1 ? opcoes[0] : null)
      }}
    >
      <DialogTrigger asChild>
        <Button>
          <UserPlus /> Novo pedido
        </Button>
      </DialogTrigger>
      <DialogContent className={cn(escolhida?.comTransporte && 'sm:max-w-2xl')}>
        <DialogHeader>
          <DialogTitle>{escolhida?.rotulo ?? 'Novo pedido'}</DialogTitle>
          <DialogDescription>{escolhida?.descricao ?? 'O outro lado recebe o pedido e decide se aceita.'}</DialogDescription>
        </DialogHeader>

        {escolhida ? (
          <>
            {opcoes.length > 1 && (
              <Button variant="link" size="sm" className="-mt-2 justify-self-start px-0" onClick={() => setEscolhida(null)}>
                ← Outro tipo de pedido
              </Button>
            )}
            <Formulario key={escolhida.tipo} opcao={escolhida} aoTerminar={() => setAberto(false)} />
          </>
        ) : (
          <div className="grid gap-2">
            {opcoes.map((o) => (
              <button
                key={o.tipo}
                type="button"
                onClick={() => setEscolhida(o)}
                className="grid gap-0.5 rounded-lg border p-3 text-left transition-colors hover:bg-muted"
              >
                <span className="text-sm font-medium">{o.rotulo}</span>
                <span className="text-xs text-muted-foreground">{o.descricao}</span>
              </button>
            ))}
          </div>
        )}
      </DialogContent>
    </Dialog>
  )
}
