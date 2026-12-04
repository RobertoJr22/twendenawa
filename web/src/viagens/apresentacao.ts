import type { EstadoViagem, SituacaoEstudante, TipoViagem, Viagem } from '@/lib/tipos'

export const ESTADOS_VIAGEM: Record<EstadoViagem, { rotulo: string; classe: string }> = {
  preparacao: { rotulo: 'Em preparação', classe: 'bg-sky-100 text-sky-900' },
  em_curso: { rotulo: 'Em curso', classe: 'bg-emerald-100 text-emerald-900' },
  concluida: { rotulo: 'Concluída', classe: 'bg-muted text-muted-foreground' },
  cancelada: { rotulo: 'Cancelada', classe: 'bg-red-100 text-red-900' },
}

export const TIPOS_VIAGEM: Record<TipoViagem, string> = { ida: 'Ida', regresso: 'Regresso' }

export const SITUACOES: Record<SituacaoEstudante, { rotulo: string; classe: string }> = {
  por_embarcar: { rotulo: 'Por embarcar', classe: 'bg-muted text-muted-foreground' },
  a_bordo: { rotulo: 'A bordo', classe: 'bg-emerald-100 text-emerald-900' },
  desembarcou: { rotulo: 'Entregue', classe: 'bg-sky-100 text-sky-900' },
  ausente: { rotulo: 'Ausente', classe: 'bg-amber-100 text-amber-900' },
}

export const CATEGORIAS_OCORRENCIA = {
  atraso: 'Atraso',
  avaria: 'Avaria',
  incidente: 'Incidente',
  comportamento: 'Comportamento',
  outro: 'Outro',
} as const

export const estaActiva = (v: Pick<Viagem, 'estado'>) => v.estado === 'preparacao' || v.estado === 'em_curso'

/** "07:00" a partir de um ISO, na hora de Luanda. */
export function hora(iso: string | null | undefined): string {
  if (!iso) return '—'
  return new Intl.DateTimeFormat('pt-AO', { hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Luanda' }).format(new Date(iso))
}

export function textoAtraso(minutos: number | null | undefined): string | null {
  if (!minutos || minutos <= 0) return null
  return minutos >= 60 ? `${Math.floor(minutos / 60)} h ${minutos % 60} min de atraso` : `${minutos} min de atraso`
}

/** Hoje (AAAA-MM-DD) na hora de Luanda. */
export const hojeEmLuanda = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Luanda' }).format(new Date())
