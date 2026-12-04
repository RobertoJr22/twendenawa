import { ArrowLeft } from 'lucide-react'
import { Link, useParams } from 'react-router'
import { Cabecalho } from '@/components/Cabecalho'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { AcompanharViagem } from '@/familia/AcompanharViagem'
import { AusenciasDoEstudante } from '@/familia/AusenciasDoEstudante'
import { HistoricoDoEstudante } from '@/familia/HistoricoDoEstudante'
import { useEstudantesACargo } from '@/ligacoes/hooks'

export function EstudanteDetalhe() {
  const estudanteId = Number(useParams().estudanteId)
  const estudantes = useEstudantesACargo()
  const estudante = estudantes.data?.find((e) => e.perfil.id === estudanteId)
  const alvo = { tipo: 'encarregado', estudanteId } as const

  const voltar = (
    <div>
      <Button variant="ghost" size="sm" asChild className="-ml-2">
        <Link to="/encarregado">
          <ArrowLeft /> Os meus estudantes
        </Link>
      </Button>
    </div>
  )

  if (estudantes.data && !estudante) {
    return (
      <div className="grid gap-6">
        {voltar}
        <Alert variant="destructive">
          <AlertDescription>Este estudante não está a seu cargo.</AlertDescription>
        </Alert>
      </div>
    )
  }

  const m = estudante?.matricula

  return (
    <div className="grid gap-6">
      {voltar}
      <Cabecalho
        titulo={estudante?.utilizador.nome ?? 'Estudante'}
        descricao={m ? [m.escola.nome, m.rota?.nome, m.paragem && `paragem ${m.paragem.nome}`, m.turno?.nome].filter(Boolean).join(' · ') : estudante && 'Ainda sem matrícula no transporte de uma escola.'}
      />

      <Tabs defaultValue="viagem">
        <TabsList>
          <TabsTrigger value="viagem">Viagem actual</TabsTrigger>
          <TabsTrigger value="historico">Histórico</TabsTrigger>
          <TabsTrigger value="ausencias">Ausências</TabsTrigger>
        </TabsList>
        <TabsContent value="viagem" className="pt-4">
          <AcompanharViagem alvo={alvo} />
        </TabsContent>
        <TabsContent value="historico" className="pt-4">
          <HistoricoDoEstudante alvo={alvo} />
        </TabsContent>
        <TabsContent value="ausencias" className="pt-4">
          <AusenciasDoEstudante alvo={alvo} />
        </TabsContent>
      </Tabs>
    </div>
  )
}
