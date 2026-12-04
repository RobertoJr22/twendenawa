import type { FormEvent, ReactNode } from 'react'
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
} from '@/components/ui/dialog'
import { ApiError, mensagemDeErro } from '@/lib/api'
import { cn } from '@/lib/utils'

/** Erro que não pertence a um campo (409, 403, sem rede...). Os 422 mostram-se junto aos campos. */
export function ErroGeral({ erro }: { erro: unknown }) {
  if (!erro || (erro instanceof ApiError && erro.status === 422 && Object.keys(erro.erros).length > 0)) return null
  return (
    <Alert variant="destructive">
      <AlertDescription>{mensagemDeErro(erro)}</AlertDescription>
    </Alert>
  )
}

/** Janela com um formulário: título, campos, erro geral e botões Cancelar/Guardar. */
export function DialogoFormulario({
  aberto,
  aoMudar,
  titulo,
  descricao,
  erro,
  aGuardar,
  rotuloGuardar = 'Guardar',
  largo,
  aoSubmeter,
  children,
}: {
  aberto: boolean
  aoMudar: (aberto: boolean) => void
  titulo: string
  descricao?: string
  erro?: unknown
  aGuardar?: boolean
  rotuloGuardar?: string
  largo?: boolean
  aoSubmeter: () => void
  children: ReactNode
}) {
  return (
    <Dialog open={aberto} onOpenChange={aoMudar}>
      <DialogContent className={cn(largo && 'sm:max-w-2xl')}>
        <DialogHeader>
          <DialogTitle>{titulo}</DialogTitle>
          {descricao && <DialogDescription>{descricao}</DialogDescription>}
        </DialogHeader>
        <form
          className="grid gap-4"
          noValidate
          onSubmit={(e: FormEvent) => {
            e.preventDefault()
            aoSubmeter()
          }}
        >
          <ErroGeral erro={erro} />
          {children}
          <DialogFooter>
            <DialogClose asChild>
              <Button type="button" variant="outline">
                Cancelar
              </Button>
            </DialogClose>
            <Button type="submit" disabled={aGuardar}>
              {aGuardar ? 'A guardar…' : rotuloGuardar}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  )
}

/** Pergunta antes de uma acção destrutiva; mostra o erro da API (ex.: 409 "em uso") se falhar. */
export function DialogoConfirmar({
  aberto,
  aoMudar,
  titulo,
  descricao,
  rotulo = 'Apagar',
  erro,
  aExecutar,
  aoConfirmar,
}: {
  aberto: boolean
  aoMudar: (aberto: boolean) => void
  titulo: string
  descricao?: ReactNode
  rotulo?: string
  erro?: unknown
  aExecutar?: boolean
  aoConfirmar: () => void
}) {
  return (
    <Dialog open={aberto} onOpenChange={aoMudar}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{titulo}</DialogTitle>
          {descricao && <DialogDescription>{descricao}</DialogDescription>}
        </DialogHeader>
        <ErroGeral erro={erro} />
        <DialogFooter>
          <DialogClose asChild>
            <Button variant="outline">Voltar</Button>
          </DialogClose>
          <Button variant="destructive" disabled={aExecutar} onClick={aoConfirmar}>
            {rotulo}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
