import { Badge } from '@/components/ui/badge'
import type { EstadoViagem, SituacaoEstudante } from '@/lib/tipos'
import { cn } from '@/lib/utils'
import { ESTADOS_VIAGEM, SITUACOES } from './apresentacao'

// À parte do mapa: as listas usam os badges sem carregar o Leaflet.

export function BadgeEstadoViagem({ estado }: { estado: EstadoViagem }) {
  const e = ESTADOS_VIAGEM[estado]
  return <Badge className={cn('border-transparent', e.classe)}>{e.rotulo}</Badge>
}

export function BadgeSituacao({ situacao }: { situacao: SituacaoEstudante }) {
  const s = SITUACOES[situacao]
  return <Badge className={cn('border-transparent', s.classe)}>{s.rotulo}</Badge>
}
