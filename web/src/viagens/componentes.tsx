import { CalendarX, MapPin } from 'lucide-react'
import type { ReactNode } from 'react'
import { Marker, Polyline, Tooltip } from 'react-leaflet'
import { Enquadrar, iconeNumerado, iconeVeiculo, Mapa } from '@/components/mapa/Mapa'
import type { Esperado, Paragem } from '@/lib/tipos'
import { hora } from './apresentacao'
import { BadgeSituacao } from './Badges'

type Ponto = { latitude: number; longitude: number }

/**
 * Mapa de uma viagem: paragens da rota (numeradas), percurso já feito (linha cheia)
 * e o veículo na última posição conhecida.
 */
export function MapaViagem({
  paragens = [],
  trajecto = [],
  veiculo,
  className,
  destaque,
}: {
  paragens?: Paragem[]
  trajecto?: Ponto[]
  veiculo?: Ponto | null
  className?: string
  /** Paragem a realçar (ex.: a do estudante). */
  destaque?: number | null
}) {
  const comCoordenadas = paragens.filter((p): p is Paragem & Ponto => p.latitude !== null && p.longitude !== null)
  const linhaRota = comCoordenadas.map((p) => [p.latitude, p.longitude] as [number, number])
  const linhaFeita = trajecto.map((p) => [p.latitude, p.longitude] as [number, number])
  // Enquadra as paragens e, se ainda não houver, o percurso feito.
  const enquadrar = linhaRota.length > 0 ? linhaRota : linhaFeita

  return (
    <Mapa className={className}>
      <Enquadrar pontos={enquadrar} />
      {linhaRota.length > 1 && <Polyline positions={linhaRota} pathOptions={{ color: '#0b3d1a', weight: 3, opacity: 0.4, dashArray: '6 8' }} />}
      {linhaFeita.length > 1 && <Polyline positions={linhaFeita} pathOptions={{ color: '#0b3d1a', weight: 5, opacity: 0.9 }} />}
      {comCoordenadas.map((p) => (
        <Marker key={p.id} position={[p.latitude, p.longitude]} icon={iconeNumerado(p.ordem, destaque === p.id)}>
          <Tooltip direction="top" offset={[0, -12]}>
            {p.ordem}. {p.nome}
          </Tooltip>
        </Marker>
      ))}
      {veiculo && (
        <Marker position={[veiculo.latitude, veiculo.longitude]} icon={iconeVeiculo()} zIndexOffset={1000}>
          <Tooltip direction="top" offset={[0, -16]}>
            Transporte
          </Tooltip>
        </Marker>
      )}
    </Mapa>
  )
}

/** Estudantes esperados, agrupados por paragem, com acções opcionais por estudante. */
export function ListaEsperados({ esperados, accoes }: { esperados: Esperado[]; accoes?: (e: Esperado) => ReactNode }) {
  const grupos = new Map<string, { titulo: string; lista: Esperado[] }>()
  for (const e of esperados) {
    const chave = e.paragem ? String(e.paragem.id) : 'sem'
    const titulo = e.paragem ? `${e.paragem.ordem}. ${e.paragem.nome}` : 'Sem paragem'
    if (!grupos.has(chave)) grupos.set(chave, { titulo, lista: [] })
    grupos.get(chave)!.lista.push(e)
  }

  if (esperados.length === 0) {
    return <p className="text-sm text-muted-foreground">Não há estudantes matriculados nesta rota e turno.</p>
  }

  return (
    <div className="grid gap-4">
      {[...grupos.entries()].map(([chave, g]) => (
        <section key={chave} className="grid gap-1">
          <h3 className="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            <MapPin className="size-3.5" /> {g.titulo}
          </h3>
          <ul className="grid gap-1">
            {g.lista.map((e) => (
              <li key={e.estudante_id} className="flex flex-wrap items-center gap-2 rounded-lg border bg-background px-3 py-2">
                <div className="grid min-w-36 flex-1">
                  <span className="text-sm font-medium">{e.estudante.nome}</span>
                  <span className="text-xs text-muted-foreground">
                    {e.embarcou_em && `Embarcou ${hora(e.embarcou_em)}`}
                    {e.desembarcou_em && ` · entregue ${hora(e.desembarcou_em)}`}
                  </span>
                  {e.aviso_ausencia && e.situacao === 'por_embarcar' && (
                    <span className="flex items-center gap-1 text-xs text-amber-800">
                      <CalendarX className="size-3" /> A família avisou que falta{e.aviso_ausencia.motivo && `: ${e.aviso_ausencia.motivo}`}
                    </span>
                  )}
                </div>
                <BadgeSituacao situacao={e.situacao} />
                {accoes?.(e)}
              </li>
            ))}
          </ul>
        </section>
      ))}
    </div>
  )
}
