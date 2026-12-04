import { useId, type ComponentProps, type ReactNode } from 'react'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { cn } from '@/lib/utils'

interface CampoProps extends ComponentProps<typeof Input> {
  rotulo: string
  erro?: string
  ajuda?: ReactNode
}

/** Input com rótulo e a mensagem de erro da API por baixo. */
export function Campo({ rotulo, erro, ajuda, className, ...props }: CampoProps) {
  const id = useId()
  const idErro = `${id}-erro`

  return (
    <div className={cn('grid gap-1.5', className)}>
      <Label htmlFor={id}>{rotulo}</Label>
      <Input id={id} aria-invalid={erro ? true : undefined} aria-describedby={erro ? idErro : undefined} {...props} />
      {erro ? (
        <p id={idErro} className="text-sm text-destructive">
          {erro}
        </p>
      ) : (
        ajuda && <p className="text-xs text-muted-foreground">{ajuda}</p>
      )}
    </div>
  )
}

/** Envolve um select ou outro controlo com rótulo e erro. */
export function CampoLivre({ rotulo, erro, children, className }: { rotulo: string; erro?: string; children: ReactNode; className?: string }) {
  return (
    <div className={cn('grid gap-1.5', className)}>
      <Label>{rotulo}</Label>
      {children}
      {erro && <p className="text-sm text-destructive">{erro}</p>}
    </div>
  )
}
