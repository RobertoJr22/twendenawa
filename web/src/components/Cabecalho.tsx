import type { ReactNode } from 'react'

/** Título da página, com descrição e acções opcionais à direita. */
export function Cabecalho({ titulo, descricao, accoes }: { titulo: string; descricao?: ReactNode; accoes?: ReactNode }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-3">
      <div className="grid gap-1">
        <h1 className="text-2xl font-semibold tracking-tight">{titulo}</h1>
        {descricao && <p className="text-sm text-muted-foreground">{descricao}</p>}
      </div>
      {accoes && <div className="flex flex-wrap gap-2">{accoes}</div>}
    </div>
  )
}
