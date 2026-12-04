import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Button } from '@/components/ui/button'
import type { Paginado } from '@/lib/tipos'

export function Paginacao({ meta, aoMudar }: { meta: Paginado<unknown>['meta']; aoMudar: (pagina: number) => void }) {
  if (meta.last_page <= 1) return null

  return (
    <div className="flex items-center justify-between gap-2 text-sm text-muted-foreground">
      <span>
        {meta.from}–{meta.to} de {meta.total}
      </span>
      <div className="flex gap-1">
        <Button variant="outline" size="sm" disabled={meta.current_page <= 1} onClick={() => aoMudar(meta.current_page - 1)}>
          <ChevronLeft /> Anterior
        </Button>
        <Button variant="outline" size="sm" disabled={meta.current_page >= meta.last_page} onClick={() => aoMudar(meta.current_page + 1)}>
          Seguinte <ChevronRight />
        </Button>
      </div>
    </div>
  )
}
