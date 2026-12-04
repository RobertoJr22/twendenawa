import { Building2, Check, UserRound, X } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { useUtilizador } from '@/auth/AuthProvider'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { ApiError, mensagemDeErro } from '@/lib/api'
import { formatarDataHora, haQuantoTempo, iniciais } from '@/lib/formatos'
import type { AccaoLigacao, Ligacao } from '@/lib/tipos'
import { cn } from '@/lib/utils'
import { ESTADOS, emNomeDe, fuiEuQuePedi, outroLado } from './apresentacao'
import { type DadosTransporte, useAccaoLigacao } from './hooks'
import { SeletorTransporte, transporteParaEnviar } from './SeletorTransporte'

const SUCESSO: Record<AccaoLigacao, string> = {
  aceitar: 'Pedido aceite.',
  recusar: 'Pedido recusado.',
  cancelar: 'Pedido cancelado.',
  terminar: 'Ligação terminada.',
}

function textoConfirmacao(ligacao: Ligacao, accao: 'recusar' | 'terminar', nome: string): string {
  if (accao === 'recusar') return `${nome} será avisado de que recusou o pedido.`
  if (ligacao.tipo === 'escola_motorista') return `${nome} deixa de estar ligado. As atribuições do motorista nesta escola também terminam.`
  if (ligacao.tipo === 'matricula') return `A matrícula termina e o estudante deixa de usar o transporte desta escola.`
  return `${nome} deixa de acompanhar as viagens deste estudante.`
}

export function CartaoLigacao({ ligacao }: { ligacao: Ligacao }) {
  const { papel, escola } = useUtilizador()
  const accao = useAccaoLigacao()
  const [confirmar, setConfirmar] = useState<'recusar' | 'terminar' | null>(null)
  const [aceitarComTransporte, setAceitarComTransporte] = useState(false)
  const [transporte, setTransporte] = useState<DadosTransporte>({})

  const outro = outroLado(ligacao)
  const porQuem = emNomeDe(ligacao, papel)
  const estado = ESTADOS[ligacao.estado]
  const pedidoPorMim = fuiEuQuePedi(ligacao)
  // A escola pode definir o transporte ao aceitar uma matrícula pedida pelo estudante.
  const escolaAceitaMatricula = ligacao.tipo === 'matricula' && ligacao.minhas_partes.includes('escola') && !!escola

  function executar(a: AccaoLigacao, dados?: DadosTransporte) {
    accao.mutate(
      { ligacao, accao: a, dados },
      {
        onSuccess: () => {
          toast.success(SUCESSO[a])
          setConfirmar(null)
          setAceitarComTransporte(false)
        },
        onError: (erro) => toast.error(mensagemDeErro(erro)),
      },
    )
  }

  const erroTransporte = accao.error instanceof ApiError ? accao.error : null
  const transporteActual = ligacao.transporte
  const Icone = outro.parte === 'escola' ? Building2 : UserRound

  return (
    <Card className="flex-row flex-wrap items-center gap-4 p-4">
      <Avatar className="size-10">
        <AvatarFallback className="bg-primary/10 text-primary">
          {outro.parte === 'escola' ? <Icone className="size-5" /> : iniciais(outro.nome)}
        </AvatarFallback>
      </Avatar>

      <div className="grid min-w-48 flex-1 gap-0.5">
        <div className="flex flex-wrap items-center gap-2">
          <span className="font-medium">{outro.nome}</span>
          <Badge className={cn('border-transparent', estado.classe)}>{estado.rotulo}</Badge>
        </div>
        <span className="text-sm text-muted-foreground">
          {outro.detalhe}
          {ligacao.parentesco && ` · ${ligacao.parentesco}`}
        </span>
        <span className="text-sm">
          {ligacao.tipo_rotulo.charAt(0).toUpperCase() + ligacao.tipo_rotulo.slice(1)}
          {porQuem && <> de <strong className="font-medium">{porQuem.nome}</strong></>}
          {transporteActual && ligacao.estado === 'aceite' && (
            <span className="text-muted-foreground">
              {' · '}
              {[transporteActual.rota?.nome, transporteActual.paragem?.nome, transporteActual.turno?.nome].filter(Boolean).join(', ') ||
                'sem transporte definido'}
            </span>
          )}
        </span>
        <span className="text-xs text-muted-foreground" title={formatarDataHora(ligacao.pedido_em)}>
          {pedidoPorMim ? 'Pedido por si' : `Pedido por ${outro.nome}`} {haQuantoTempo(ligacao.pedido_em)}
        </span>
      </div>

      <div className="flex flex-wrap gap-2">
        {ligacao.pode.aceitar && (
          <Button
            size="sm"
            disabled={accao.isPending}
            onClick={() => (escolaAceitaMatricula ? setAceitarComTransporte(true) : executar('aceitar'))}
          >
            <Check /> Aceitar
          </Button>
        )}
        {ligacao.pode.recusar && (
          <Button size="sm" variant="outline" disabled={accao.isPending} onClick={() => setConfirmar('recusar')}>
            <X /> Recusar
          </Button>
        )}
        {ligacao.pode.cancelar && (
          <Button size="sm" variant="outline" disabled={accao.isPending} onClick={() => executar('cancelar')}>
            Cancelar pedido
          </Button>
        )}
        {ligacao.pode.terminar && (
          <Button size="sm" variant="ghost" className="text-destructive" disabled={accao.isPending} onClick={() => setConfirmar('terminar')}>
            Terminar
          </Button>
        )}
      </div>

      <Dialog open={confirmar !== null} onOpenChange={(aberto) => !aberto && setConfirmar(null)}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{confirmar === 'recusar' ? 'Recusar o pedido?' : 'Terminar a ligação?'}</DialogTitle>
            <DialogDescription>{confirmar && textoConfirmacao(ligacao, confirmar, outro.nome)}</DialogDescription>
          </DialogHeader>
          <DialogFooter>
            <DialogClose asChild>
              <Button variant="outline">Voltar</Button>
            </DialogClose>
            <Button variant="destructive" disabled={accao.isPending} onClick={() => confirmar && executar(confirmar)}>
              {confirmar === 'recusar' ? 'Recusar' : 'Terminar'}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {escolaAceitaMatricula && escola && (
        <Dialog open={aceitarComTransporte} onOpenChange={setAceitarComTransporte}>
          <DialogContent className="sm:max-w-2xl">
            <DialogHeader>
              <DialogTitle>Aceitar a matrícula de {outro.nome}</DialogTitle>
              <DialogDescription>Pode já indicar a rota, a paragem e o turno, ou fazê-lo depois na lista de estudantes.</DialogDescription>
            </DialogHeader>
            <SeletorTransporte
              escolaId={escola.id}
              valor={transporte}
              aoMudar={setTransporte}
              erros={{
                rota_id: erroTransporte?.campo('rota_id'),
                paragem_id: erroTransporte?.campo('paragem_id'),
                turno_id: erroTransporte?.campo('turno_id'),
              }}
            />
            <DialogFooter>
              <DialogClose asChild>
                <Button variant="outline">Voltar</Button>
              </DialogClose>
              <Button disabled={accao.isPending} onClick={() => executar('aceitar', transporteParaEnviar(transporte))}>
                <Check /> Aceitar
              </Button>
            </DialogFooter>
          </DialogContent>
        </Dialog>
      )}
    </Card>
  )
}
