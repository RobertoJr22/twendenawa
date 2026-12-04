import { CampoLivre } from '@/components/Campo'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { type DadosTransporte, useParagensDaRota, useRotasDaEscola, useTurnosDaEscola } from './hooks'

const NENHUM = 'nenhum'

/**
 * Rota, paragem e turno de uma matrícula (todos opcionais: a escola pode definir depois).
 * Mudar de rota limpa a paragem, como na API.
 */
export function SeletorTransporte({
  escolaId,
  valor,
  aoMudar,
  erros = {},
}: {
  escolaId: number
  valor: DadosTransporte
  aoMudar: (valor: DadosTransporte) => void
  erros?: Partial<Record<keyof DadosTransporte, string>>
}) {
  const rotas = useRotasDaEscola(escolaId)
  const paragens = useParagensDaRota(escolaId, valor.rota_id)
  const turnos = useTurnosDaEscola(escolaId)

  const numero = (v: string) => (v === NENHUM ? null : Number(v))

  return (
    <div className="grid gap-3 sm:grid-cols-3">
      <CampoLivre rotulo="Rota" erro={erros.rota_id}>
        <Select value={valor.rota_id ? String(valor.rota_id) : NENHUM} onValueChange={(v) => aoMudar({ ...valor, rota_id: numero(v), paragem_id: null })}>
          <SelectTrigger className="w-full">
            <SelectValue placeholder="Sem rota" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={NENHUM}>Sem rota</SelectItem>
            {rotas.data?.map((r) => (
              <SelectItem key={r.id} value={String(r.id)}>
                {r.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </CampoLivre>

      <CampoLivre rotulo="Paragem" erro={erros.paragem_id}>
        <Select
          value={valor.paragem_id ? String(valor.paragem_id) : NENHUM}
          onValueChange={(v) => aoMudar({ ...valor, paragem_id: numero(v) })}
          disabled={!valor.rota_id}
        >
          <SelectTrigger className="w-full">
            <SelectValue placeholder="Sem paragem" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={NENHUM}>Sem paragem</SelectItem>
            {paragens.data?.map((p) => (
              <SelectItem key={p.id} value={String(p.id)}>
                {p.ordem}. {p.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </CampoLivre>

      <CampoLivre rotulo="Turno" erro={erros.turno_id}>
        <Select value={valor.turno_id ? String(valor.turno_id) : NENHUM} onValueChange={(v) => aoMudar({ ...valor, turno_id: numero(v) })}>
          <SelectTrigger className="w-full">
            <SelectValue placeholder="Sem turno" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={NENHUM}>Sem turno</SelectItem>
            {turnos.data
              ?.filter((t) => t.ativo)
              .map((t) => (
                <SelectItem key={t.id} value={String(t.id)}>
                  {t.nome} ({t.hora_ida})
                </SelectItem>
              ))}
          </SelectContent>
        </Select>
      </CampoLivre>
    </div>
  )
}

/** Só os campos preenchidos, para não apagar o que já estava definido. */
export function transporteParaEnviar(valor: DadosTransporte): DadosTransporte {
  return Object.fromEntries(Object.entries(valor).filter(([, v]) => v)) as DadosTransporte
}
