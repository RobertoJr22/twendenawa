import type { LucideIcon } from 'lucide-react'
import type { ReactNode } from 'react'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Card } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { mensagemDeErro } from '@/lib/api'

/** A carregar → esqueleto; erro → alerta; lista vazia → mensagem; senão o conteúdo. */
export function EstadoConsulta<T>({
  consulta,
  vazio,
  icone: Icone,
  children,
}: {
  consulta: { data: T[] | undefined; isPending: boolean; error: unknown }
  vazio: ReactNode
  icone: LucideIcon
  children: (dados: T[]) => ReactNode
}) {
  if (consulta.error) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{mensagemDeErro(consulta.error)}</AlertDescription>
      </Alert>
    )
  }
  if (consulta.isPending || !consulta.data) {
    return (
      <div className="grid gap-2">
        {[1, 2, 3].map((i) => (
          <Skeleton key={i} className="h-12" />
        ))}
      </div>
    )
  }
  if (consulta.data.length === 0) {
    return (
      <Card className="items-center gap-2 py-12 text-center text-muted-foreground">
        <Icone className="size-8" />
        <div>{vazio}</div>
      </Card>
    )
  }
  return <>{children(consulta.data)}</>
}
