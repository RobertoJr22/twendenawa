import { Link } from 'react-router'
import { Cabecalho } from '@/components/Cabecalho'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { AcompanharViagem } from '@/familia/AcompanharViagem'
import { usePainelEstudante } from '@/familia/hooks'
import { formatarDia } from '@/lib/formatos'

const EU = { tipo: 'estudante' } as const

export function ViagemActual() {
  const painel = usePainelEstudante()
  const p = painel.data
  const t = p?.matricula?.transporte

  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Viagem actual" />

      {painel.isPending ? (
        <Skeleton className="h-24" />
      ) : !p?.matricula ? (
        <Card className="gap-1 p-4 text-sm text-muted-foreground">
          <p>Ainda não está matriculado no transporte de nenhuma escola.</p>
          <p>
            Peça a matrícula em{' '}
            <Link to="/ligacoes" className="font-medium text-foreground underline">
              Ligações
            </Link>{' '}
            ou peça ao seu encarregado.
          </p>
        </Card>
      ) : (
        <>
          <AcompanharViagem alvo={EU} />
          <div className="grid gap-6 md:grid-cols-2">
            <Card>
              <CardHeader>
                <CardTitle>O meu transporte</CardTitle>
              </CardHeader>
              <CardContent className="grid gap-1 text-sm">
                <span className="font-medium">{p.matricula.escola?.nome}</span>
                <span className="text-muted-foreground">
                  {[t?.rota?.nome, t?.paragem && `paragem ${t.paragem.nome}`, t?.turno && `${t.turno.nome} (${t.turno.hora_ida})`].filter(Boolean).join(' · ') ||
                    'A escola ainda não definiu a rota, a paragem e o turno.'}
                </span>
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>Próximas ausências</CardTitle>
              </CardHeader>
              <CardContent className="grid gap-1 text-sm">
                {p.proximas_ausencias.length === 0 ? (
                  <span className="text-muted-foreground">Nenhuma.</span>
                ) : (
                  p.proximas_ausencias.map((a) => <span key={a.id}>{formatarDia(a.dia)}</span>)
                )}
                <Link to="/estudante/ausencias" className="text-sm font-medium underline">
                  Avisar que falto
                </Link>
              </CardContent>
            </Card>
          </div>
        </>
      )}
    </div>
  )
}
