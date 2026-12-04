import { CalendarX, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { Campo, CampoLivre } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { ApiError } from '@/lib/api'
import { formatarDia } from '@/lib/formatos'
import type { Ausencia, TipoAusencia } from '@/lib/tipos'
import { hojeEmLuanda } from '@/viagens/apresentacao'
import { type Alvo, TIPOS_AUSENCIA, useAusencias, useGerirAusencias } from './hooks'

/**
 * Avisos de "não vai" de hoje em diante. O motorista vê o aviso na lista do dia e o
 * estudante não conta como falta.
 */
export function AusenciasDoEstudante({ alvo }: { alvo: Alvo }) {
  const ausencias = useAusencias(alvo)
  const { avisar, retirar } = useGerirAusencias(alvo)
  const [aberto, setAberto] = useState(false)
  const [aRetirar, setARetirar] = useState<Ausencia | null>(null)
  const [dados, setDados] = useState<{ dia: string; tipo: TipoAusencia; motivo: string }>({ dia: '', tipo: 'dia_todo', motivo: '' })
  const erro = avisar.error instanceof ApiError ? avisar.error : null

  function abrir() {
    avisar.reset()
    setDados({ dia: hojeEmLuanda(), tipo: 'dia_todo', motivo: '' })
    setAberto(true)
  }

  return (
    <div className="grid gap-4">
      <div>
        <Button onClick={abrir}>
          <Plus /> Avisar que falta
        </Button>
      </div>

      <EstadoConsulta consulta={ausencias} icone={CalendarX} vazio="Não há avisos de ausência para os próximos dias.">
        {(lista) => (
          <Card className="gap-0 divide-y py-0">
            {lista.map((a) => (
              <div key={a.id} className="flex items-center gap-3 px-4 py-3">
                <div className="grid flex-1">
                  <span className="font-medium">
                    {formatarDia(a.dia)} · {TIPOS_AUSENCIA[a.tipo]}
                  </span>
                  {a.motivo && <span className="text-sm text-muted-foreground">{a.motivo}</span>}
                </div>
                <Button variant="ghost" size="icon" aria-label={`Retirar aviso de ${formatarDia(a.dia)}`} onClick={() => (retirar.reset(), setARetirar(a))}>
                  <Trash2 />
                </Button>
              </div>
            ))}
          </Card>
        )}
      </EstadoConsulta>

      <DialogoFormulario
        aberto={aberto}
        aoMudar={setAberto}
        titulo="Avisar que falta"
        descricao="O motorista vê o aviso na lista do dia."
        erro={avisar.error}
        aGuardar={avisar.isPending}
        rotuloGuardar="Avisar"
        aoSubmeter={() =>
          avisar.mutate(
            { dia: dados.dia, tipo: dados.tipo, motivo: dados.motivo.trim() || null },
            { onSuccess: () => (toast.success('Aviso registado.'), setAberto(false)) },
          )
        }
      >
        <Campo rotulo="Dia" type="date" min={hojeEmLuanda()} value={dados.dia} onChange={(e) => setDados((d) => ({ ...d, dia: e.target.value }))} erro={erro?.campo('dia')} />
        <CampoLivre rotulo="Viagens" erro={erro?.campo('tipo')}>
          <Select value={dados.tipo} onValueChange={(v) => setDados((d) => ({ ...d, tipo: v as TipoAusencia }))}>
            <SelectTrigger className="w-full" aria-label="Viagens">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {Object.entries(TIPOS_AUSENCIA).map(([valor, rotulo]) => (
                <SelectItem key={valor} value={valor}>
                  {rotulo}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </CampoLivre>
        <Campo rotulo="Motivo (opcional)" value={dados.motivo} onChange={(e) => setDados((d) => ({ ...d, motivo: e.target.value }))} erro={erro?.campo('motivo')} />
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aRetirar !== null}
        aoMudar={(v) => !v && setARetirar(null)}
        titulo="Retirar o aviso?"
        descricao={aRetirar ? `${formatarDia(aRetirar.dia)} · ${TIPOS_AUSENCIA[aRetirar.tipo]}. O estudante volta a ser esperado.` : undefined}
        rotulo="Retirar"
        erro={retirar.error}
        aExecutar={retirar.isPending}
        aoConfirmar={() => aRetirar && retirar.mutate(aRetirar.id, { onSuccess: () => (toast.success('Aviso retirado.'), setARetirar(null)) })}
      />
    </div>
  )
}
