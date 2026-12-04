import type { ReactNode } from 'react'
import { Logo } from '@/components/Logo'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { cn } from '@/lib/utils'

/** Página centrada com o logótipo, para login e registo. */
export function MolduraConvidado({
  titulo,
  descricao,
  largo = false,
  children,
}: {
  titulo: string
  descricao?: string
  largo?: boolean
  children: ReactNode
}) {
  return (
    <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-primary/5 p-4 py-10">
      <div className="flex flex-col items-center gap-2 text-center">
        <Logo className="size-16 rounded-2xl" />
        <span className="text-xl font-semibold tracking-tight">Twendenawa</span>
        <span className="text-sm text-muted-foreground">Vamos bem, vamos longe!</span>
      </div>
      <Card className={cn('w-full', largo ? 'max-w-2xl' : 'max-w-sm')}>
        <CardHeader>
          <CardTitle className="text-lg">{titulo}</CardTitle>
          {descricao && <CardDescription>{descricao}</CardDescription>}
        </CardHeader>
        <CardContent>{children}</CardContent>
      </Card>
    </div>
  )
}
