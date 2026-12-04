import { Cabecalho } from '@/components/Cabecalho'
import { AusenciasDoEstudante } from '@/familia/AusenciasDoEstudante'
import { HistoricoDoEstudante } from '@/familia/HistoricoDoEstudante'

const EU = { tipo: 'estudante' } as const

export function HistoricoEstudante() {
  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Histórico" descricao="As suas viagens: quando embarcou, quando foi entregue e as faltas." />
      <HistoricoDoEstudante alvo={EU} />
    </div>
  )
}

export function AusenciasEstudante() {
  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Ausências" descricao="Avise quando não vai, para o motorista não ficar à espera." />
      <AusenciasDoEstudante alvo={EU} />
    </div>
  )
}
