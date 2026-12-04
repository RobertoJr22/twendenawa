import { useQuery } from '@tanstack/react-query'
import { Bus, Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo, CampoLivre } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useDaEscola, useGravarNaEscola } from '@/escola/hooks'
import { api, ApiError } from '@/lib/api'
import type { ItemCatalogo, Recurso, Veiculo } from '@/lib/tipos'

interface Dados {
  marca_id: string
  modelo_id: string
  matricula: string
  vin: string
  capacidade: string
  cor: string
  ativo: boolean
}

const VAZIO: Dados = { marca_id: '', modelo_id: '', matricula: '', vin: '', capacidade: '', cor: '', ativo: true }

function useCatalogo(caminho: string | null) {
  return useQuery({
    queryKey: ['catalogo', caminho],
    queryFn: async () => (await api.get<Recurso<ItemCatalogo[]>>(`/catalogo/${caminho}`)).data,
    enabled: !!caminho,
    staleTime: 10 * 60_000,
  })
}

export function Veiculos() {
  const veiculos = useDaEscola<Veiculo[]>('veiculos')
  const { criar, editar, apagar } = useGravarNaEscola<Veiculo>('veiculos')
  const [aEditar, setAEditar] = useState<Veiculo | 'novo' | null>(null)
  const [aApagar, setAApagar] = useState<Veiculo | null>(null)
  const [dados, setDados] = useState<Dados>(VAZIO)
  const marcas = useCatalogo('marcas')
  const modelos = useCatalogo(dados.marca_id ? `marcas/${dados.marca_id}/modelos` : null)

  const gravar = aEditar === 'novo' ? criar : editar
  const erro = gravar.error instanceof ApiError ? gravar.error : null
  const mudar = (campo: keyof Dados) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))

  function abrir(v: Veiculo | 'novo') {
    criar.reset()
    editar.reset()
    setDados(
      v === 'novo'
        ? VAZIO
        : {
            marca_id: v.modelo?.marca ? String(v.modelo.marca.id) : '',
            modelo_id: v.modelo ? String(v.modelo.id) : '',
            matricula: v.matricula,
            vin: v.vin ?? '',
            capacidade: String(v.capacidade),
            cor: v.cor ?? '',
            ativo: v.ativo,
          },
    )
    setAEditar(v)
  }

  function guardar() {
    const corpo = {
      modelo_id: dados.modelo_id ? Number(dados.modelo_id) : null,
      matricula: dados.matricula.trim().toUpperCase(),
      vin: dados.vin.trim().toUpperCase() || null,
      capacidade: dados.capacidade ? Number(dados.capacidade) : null,
      cor: dados.cor.trim() || null,
      ativo: dados.ativo,
    }
    const fim = { onSuccess: () => (toast.success('Veículo guardado.'), setAEditar(null)) }
    if (aEditar === 'novo') criar.mutate(corpo, fim)
    else if (aEditar) editar.mutate({ id: aEditar.id, dados: corpo }, fim)
  }

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Veículos"
        descricao="A frota da escola. Um veículo em serviço tem uma atribuição activa."
        accoes={
          <Button onClick={() => abrir('novo')}>
            <Plus /> Novo veículo
          </Button>
        }
      />

      <EstadoConsulta consulta={veiculos} icone={Bus} vazio="Ainda não registou veículos.">
        {(lista) => (
          <Card className="py-0">
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Matrícula</TableHead>
                  <TableHead>Modelo</TableHead>
                  <TableHead>Lugares</TableHead>
                  <TableHead>Cor</TableHead>
                  <TableHead>Estado</TableHead>
                  <TableHead className="w-24" />
                </TableRow>
              </TableHeader>
              <TableBody>
                {lista.map((v) => (
                  <TableRow key={v.id}>
                    <TableCell className="font-mono font-medium">{v.matricula}</TableCell>
                    <TableCell>{[v.modelo?.marca?.nome, v.modelo?.nome].filter(Boolean).join(' ')}</TableCell>
                    <TableCell>{v.capacidade}</TableCell>
                    <TableCell>{v.cor ?? '—'}</TableCell>
                    <TableCell className="space-x-1">
                      {!v.ativo ? <Badge variant="outline">Inactivo</Badge> : v.em_servico ? <Badge>Em serviço</Badge> : <Badge variant="secondary">Livre</Badge>}
                    </TableCell>
                    <TableCell className="text-right">
                      <Button variant="ghost" size="icon-sm" aria-label={`Editar ${v.matricula}`} onClick={() => abrir(v)}>
                        <Pencil />
                      </Button>
                      <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`Apagar ${v.matricula}`}
                        onClick={() => {
                          apagar.reset()
                          setAApagar(v)
                        }}
                      >
                        <Trash2 />
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </EstadoConsulta>

      <DialogoFormulario
        aberto={aEditar !== null}
        aoMudar={(v) => !v && setAEditar(null)}
        titulo={aEditar === 'novo' ? 'Novo veículo' : 'Editar veículo'}
        erro={gravar.error}
        aGuardar={gravar.isPending}
        aoSubmeter={guardar}
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <CampoLivre rotulo="Marca">
            <Select value={dados.marca_id} onValueChange={(v) => setDados({ ...dados, marca_id: v, modelo_id: '' })}>
              <SelectTrigger className="w-full">
                <SelectValue placeholder="Escolha a marca" />
              </SelectTrigger>
              <SelectContent>
                {marcas.data?.map((m) => (
                  <SelectItem key={m.id} value={String(m.id)}>
                    {m.nome}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </CampoLivre>
          <CampoLivre rotulo="Modelo" erro={erro?.campo('modelo_id')}>
            <Select value={dados.modelo_id} onValueChange={(v) => setDados({ ...dados, modelo_id: v })} disabled={!dados.marca_id}>
              <SelectTrigger className="w-full" aria-invalid={erro?.campo('modelo_id') ? true : undefined}>
                <SelectValue placeholder="Escolha o modelo" />
              </SelectTrigger>
              <SelectContent>
                {modelos.data?.map((m) => (
                  <SelectItem key={m.id} value={String(m.id)}>
                    {m.nome}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </CampoLivre>
          <Campo rotulo="Matrícula" placeholder="LD-12-34-AB" className="uppercase" value={dados.matricula} onChange={mudar('matricula')} erro={erro?.campo('matricula')} />
          <Campo rotulo="Lugares" type="number" min={1} max={100} value={dados.capacidade} onChange={mudar('capacidade')} erro={erro?.campo('capacidade')} />
          <Campo rotulo="Cor (opcional)" value={dados.cor} onChange={mudar('cor')} erro={erro?.campo('cor')} />
          <Campo rotulo="VIN / chassis (opcional)" maxLength={17} value={dados.vin} onChange={mudar('vin')} erro={erro?.campo('vin')} />
        </div>
        <div className="flex items-center gap-2">
          <Switch id="veiculo-activo" checked={dados.ativo} onCheckedChange={(v) => setDados({ ...dados, ativo: v })} />
          <Label htmlFor="veiculo-activo">Activo</Label>
        </div>
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aApagar !== null}
        aoMudar={(v) => !v && setAApagar(null)}
        titulo={`Apagar o veículo ${aApagar?.matricula}?`}
        descricao="Um veículo com atribuição activa não pode ser apagado: termine a atribuição primeiro."
        erro={apagar.error}
        aExecutar={apagar.isPending}
        aoConfirmar={() => aApagar && apagar.mutate(aApagar.id, { onSuccess: () => (toast.success('Veículo apagado.'), setAApagar(null)) })}
      />
    </div>
  )
}
