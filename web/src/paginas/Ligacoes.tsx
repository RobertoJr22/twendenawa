import { UserPlus } from 'lucide-react'
import { useSearchParams } from 'react-router'
import { useUtilizador } from '@/auth/AuthProvider'
import { Cabecalho } from '@/components/Cabecalho'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Card } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { CartaoLigacao } from '@/ligacoes/CartaoLigacao'
import { type FiltroLigacoes, useLigacoes, usePedidosRecebidos } from '@/ligacoes/hooks'
import { NovoPedido } from '@/ligacoes/NovoPedido'
import { mensagemDeErro } from '@/lib/api'
import type { Ligacao, Papel } from '@/lib/tipos'

type Separador = 'recebidos' | 'enviados' | 'activas' | 'historico'

const SEPARADORES: { valor: Separador; rotulo: string; filtro: FiltroLigacoes; vazio: string }[] = [
  { valor: 'recebidos', rotulo: 'Recebidos', filtro: { direcao: 'recebidos' }, vazio: 'Não tem pedidos à espera de resposta.' },
  { valor: 'enviados', rotulo: 'Enviados', filtro: { direcao: 'enviados' }, vazio: 'Não tem pedidos à espera do outro lado.' },
  { valor: 'activas', rotulo: 'Activas', filtro: { estado: 'aceite' }, vazio: 'Ainda não tem ligações activas.' },
  { valor: 'historico', rotulo: 'Histórico', filtro: {}, vazio: 'Sem pedidos recusados, cancelados ou terminados.' },
]

const DESCRICAO: Partial<Record<Papel, string>> = {
  gestor_escola: 'Convites a motoristas e matrículas de estudantes na sua escola.',
  motorista: 'A escola para a qual conduz.',
  estudante: 'A sua escola e os seus encarregados.',
  encarregado: 'Os estudantes a seu cargo e as matrículas deles.',
}

const terminadas = (l: Ligacao) => l.estado === 'recusado' || l.estado === 'cancelado' || l.estado === 'terminado'

export function Ligacoes() {
  const { papel } = useUtilizador()
  const [params, setParams] = useSearchParams()
  const separador = SEPARADORES.find((s) => s.valor === params.get('ver')) ?? SEPARADORES[0]

  const recebidos = usePedidosRecebidos()
  const lista = useLigacoes(separador.filtro)
  const ligacoes = separador.valor === 'historico' ? lista.data?.filter(terminadas) : lista.data
  const totalRecebidos = recebidos.data?.length ?? 0

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Ligações" descricao={DESCRICAO[papel]} accoes={<NovoPedido />} />

      <Tabs value={separador.valor} onValueChange={(v) => setParams(v === 'recebidos' ? {} : { ver: v }, { replace: true })}>
        <TabsList>
          {SEPARADORES.map((s) => (
            <TabsTrigger key={s.valor} value={s.valor}>
              {s.rotulo}
              {s.valor === 'recebidos' && totalRecebidos > 0 && (
                <span className="ml-1 rounded-full bg-destructive px-1.5 text-[10px] leading-4 font-semibold text-white">{totalRecebidos}</span>
              )}
            </TabsTrigger>
          ))}
        </TabsList>
      </Tabs>

      {lista.error ? (
        <Alert variant="destructive">
          <AlertDescription>{mensagemDeErro(lista.error)}</AlertDescription>
        </Alert>
      ) : lista.isPending ? (
        <div className="grid gap-3">
          {[1, 2].map((i) => (
            <Skeleton key={i} className="h-24" />
          ))}
        </div>
      ) : !ligacoes?.length ? (
        <Card className="items-center gap-2 py-12 text-center text-muted-foreground">
          <UserPlus className="size-8" />
          <p>{separador.vazio}</p>
        </Card>
      ) : (
        <div className="grid gap-3">
          {ligacoes.map((l) => (
            <CartaoLigacao key={`${l.tipo}-${l.id}`} ligacao={l} />
          ))}
        </div>
      )}
    </div>
  )
}
