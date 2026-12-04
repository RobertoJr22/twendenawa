const dataHora = new Intl.DateTimeFormat('pt-AO', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Africa/Luanda' })
const data = new Intl.DateTimeFormat('pt-AO', { dateStyle: 'medium', timeZone: 'Africa/Luanda' })
const relativo = new Intl.RelativeTimeFormat('pt', { numeric: 'auto' })

export function formatarDataHora(iso: string | null | undefined): string {
  return iso ? dataHora.format(new Date(iso)) : '—'
}

/** "2026-12-04" → "4 de dez. de 2026" (a data é do calendário, sem fuso). */
export function formatarDia(dia: string | null | undefined): string {
  return dia ? data.format(new Date(`${dia}T12:00:00`)) : '—'
}

/** "há 5 minutos", "ontem", ... */
export function haQuantoTempo(iso: string | null | undefined, agora = Date.now()): string {
  if (!iso) return ''
  const segundos = Math.round((new Date(iso).getTime() - agora) / 1000)
  const passos: [Intl.RelativeTimeFormatUnit, number][] = [
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
  ]
  for (const [unidade, s] of passos) {
    if (Math.abs(segundos) >= s) return relativo.format(Math.round(segundos / s), unidade)
  }
  return 'agora mesmo'
}

export function iniciais(nome: string): string {
  const partes = nome.trim().split(/\s+/)
  return ((partes[0]?.[0] ?? '') + (partes.length > 1 ? partes[partes.length - 1][0] : '')).toUpperCase()
}
