import { ArrowDown, ArrowLeft, ArrowUp, MapPin, Pencil, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { Marker, Polyline, Tooltip } from 'react-leaflet'
import { Link, useNavigate, useParams } from 'react-router'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario } from '@/components/Dialogos'
import { AoClicar, Enquadrar, iconeNumerado, Mapa } from '@/components/mapa/Mapa'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Skeleton } from '@/components/ui/skeleton'
import { Switch } from '@/components/ui/switch'
import { Textarea } from '@/components/ui/textarea'
import { useDaEscola, useGravarNaEscola } from '@/escola/hooks'
import { ApiError, mensagemDeErro } from '@/lib/api'
import type { Paragem, Rota } from '@/lib/tipos'
import { cn } from '@/lib/utils'

type ParagemNoMapa = Paragem & { latitude: number; longitude: number }

/** Nova paragem (vinda de um clique no mapa) ou paragem a renomear. */
type Edicao = { tipo: 'nova'; latitude: number; longitude: number } | { tipo: 'editar'; paragem: Paragem }

function EditarRota({ rota }: { rota: Rota }) {
  const { editar, apagar } = useGravarNaEscola<Rota>('rotas')
  const navigate = useNavigate()
  const [aberto, setAberto] = useState(false)
  const [aApagar, setAApagar] = useState(false)
  const [dados, setDados] = useState({ nome: rota.nome, descricao: rota.descricao ?? '', ativo: rota.ativo })
  const erro = editar.error instanceof ApiError ? editar.error : null

  return (
    <>
      <Button
        variant="outline"
        onClick={() => {
          editar.reset()
          setDados({ nome: rota.nome, descricao: rota.descricao ?? '', ativo: rota.ativo })
          setAberto(true)
        }}
      >
        <Pencil /> Editar rota
      </Button>
      <Button
        variant="ghost"
        className="text-destructive"
        onClick={() => {
          apagar.reset()
          setAApagar(true)
        }}
      >
        <Trash2 /> Apagar
      </Button>

      <DialogoFormulario
        aberto={aberto}
        aoMudar={setAberto}
        titulo="Editar rota"
        erro={editar.error}
        aGuardar={editar.isPending}
        aoSubmeter={() =>
          editar.mutate(
            { id: rota.id, dados: { ...dados, descricao: dados.descricao || null } },
            { onSuccess: () => (toast.success('Rota guardada.'), setAberto(false)) },
          )
        }
      >
        <Campo rotulo="Nome" value={dados.nome} onChange={(e) => setDados({ ...dados, nome: e.target.value })} erro={erro?.campo('nome')} />
        <div className="grid gap-1.5">
          <Label htmlFor="rota-desc">Descrição</Label>
          <Textarea id="rota-desc" value={dados.descricao} onChange={(e) => setDados({ ...dados, descricao: e.target.value })} />
        </div>
        <div className="flex items-center gap-2">
          <Switch id="rota-activa" checked={dados.ativo} onCheckedChange={(v) => setDados({ ...dados, ativo: v })} />
          <Label htmlFor="rota-activa">Activa</Label>
        </div>
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aApagar}
        aoMudar={setAApagar}
        titulo={`Apagar a rota ${rota.nome}?`}
        descricao="As paragens também são apagadas. Uma rota com estudantes ou atribuições activas não pode ser apagada: desactive-a."
        erro={apagar.error}
        aExecutar={apagar.isPending}
        aoConfirmar={() =>
          apagar.mutate(rota.id, {
            onSuccess: () => {
              toast.success('Rota apagada.')
              navigate('/escola/rotas', { replace: true })
            },
          })
        }
      />
    </>
  )
}

export function RotaDetalhe() {
  const { rotaId } = useParams()
  const rota = useDaEscola<Rota>(`rotas/${rotaId}`)
  const paragens = useDaEscola<Paragem[]>(`rotas/${rotaId}/paragens`)
  const gravar = useGravarNaEscola<Paragem>(`rotas/${rotaId}/paragens`)
  const [edicao, setEdicao] = useState<Edicao | null>(null)
  const [nome, setNome] = useState('')
  const [aApagar, setAApagar] = useState<Paragem | null>(null)
  const [seleccionada, setSeleccionada] = useState<number | null>(null)

  const lista = paragens.data ?? []
  const noMapa = lista.filter((p): p is ParagemNoMapa => p.latitude !== null && p.longitude !== null)
  const pontos = noMapa.map((p) => [p.latitude, p.longitude] as [number, number])
  const gravarParagem = edicao?.tipo === 'nova' ? gravar.criar : gravar.editar
  const erroParagem = gravarParagem.error instanceof ApiError ? gravarParagem.error : null
  const aMover = gravar.editar.isPending || gravar.accao.isPending

  function abrirNova(latitude: number, longitude: number) {
    gravar.criar.reset()
    setNome('')
    setEdicao({ tipo: 'nova', latitude, longitude })
  }

  function guardarParagem() {
    if (!edicao) return
    const fim = { onSuccess: () => (toast.success('Paragem guardada.'), setEdicao(null)) }
    if (edicao.tipo === 'nova') gravar.criar.mutate({ nome, latitude: edicao.latitude, longitude: edicao.longitude }, fim)
    else gravar.editar.mutate({ id: edicao.paragem.id, dados: { nome } }, fim)
  }

  function mover(p: Paragem, lat: number, lng: number) {
    gravar.editar.mutate(
      { id: p.id, dados: { latitude: Number(lat.toFixed(7)), longitude: Number(lng.toFixed(7)) } },
      { onSuccess: () => toast.success(`${p.nome} mudou de sítio.`), onError: (e) => toast.error(mensagemDeErro(e)) },
    )
  }

  function trocar(indice: number, delta: -1 | 1) {
    const ids = lista.map((p) => p.id)
    const alvo = indice + delta
    ;[ids[indice], ids[alvo]] = [ids[alvo], ids[indice]]
    gravar.accao.mutate({ accao: 'ordenar', dados: { ids } }, { onError: (e) => toast.error(mensagemDeErro(e)) })
  }

  if (rota.error) {
    return (
      <Alert variant="destructive">
        <AlertDescription>{mensagemDeErro(rota.error)}</AlertDescription>
      </Alert>
    )
  }

  return (
    <div className="grid gap-6">
      <Link to="/escola/rotas" className="flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground">
        <ArrowLeft className="size-4" /> Rotas
      </Link>
      {rota.data ? (
        <Cabecalho
          titulo={rota.data.nome}
          descricao={
            <>
              {!rota.data.ativo && <Badge variant="outline">Inactiva</Badge>} {rota.data.descricao}
            </>
          }
          accoes={<EditarRota rota={rota.data} />}
        />
      ) : (
        <Skeleton className="h-9 w-64" />
      )}

      <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div className="grid gap-2">
          <Mapa className="h-[28rem]">
            <Enquadrar pontos={pontos} />
            <AoClicar aoClicar={abrirNova} />
            {pontos.length > 1 && <Polyline positions={pontos} pathOptions={{ color: '#0b3d1a', weight: 4, opacity: 0.7, dashArray: '6 8' }} />}
            {noMapa.map((p) => (
              <Marker
                key={`${p.id}-${p.ordem}-${p.latitude}-${p.longitude}`}
                position={[p.latitude, p.longitude]}
                icon={iconeNumerado(p.ordem, seleccionada === p.id)}
                draggable
                eventHandlers={{
                  dragend: (e) => {
                    const { lat, lng } = e.target.getLatLng()
                    mover(p, lat, lng)
                  },
                  click: () => setSeleccionada(p.id),
                }}
              >
                <Tooltip direction="top" offset={[0, -12]}>
                  {p.ordem}. {p.nome}
                </Tooltip>
              </Marker>
            ))}
          </Mapa>
          <p className="text-xs text-muted-foreground">Clique no mapa para acrescentar uma paragem no fim do percurso. Arraste um marcador para o mudar de sítio.</p>
        </div>

        <Card className="self-start">
          <CardHeader>
            <CardTitle>Paragens ({lista.length})</CardTitle>
          </CardHeader>
          <CardContent className="grid gap-1">
            {paragens.isPending ? (
              <Skeleton className="h-24" />
            ) : lista.length === 0 ? (
              <p className="flex items-center gap-2 text-sm text-muted-foreground">
                <MapPin className="size-4" /> Clique no mapa para marcar a primeira paragem.
              </p>
            ) : (
              <ol className="grid gap-1">
                {lista.map((p, i) => (
                  <li
                    key={p.id}
                    className={cn('flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm', seleccionada === p.id ? 'bg-brand/20' : 'hover:bg-muted')}
                    onMouseEnter={() => setSeleccionada(p.id)}
                    onMouseLeave={() => setSeleccionada(null)}
                  >
                    <span className="grid size-6 shrink-0 place-items-center rounded-full bg-primary text-xs font-semibold text-primary-foreground">{p.ordem}</span>
                    <span className="flex-1 truncate">{p.nome}</span>
                    <Button variant="ghost" size="icon-xs" aria-label="Subir" disabled={i === 0 || aMover} onClick={() => trocar(i, -1)}>
                      <ArrowUp />
                    </Button>
                    <Button variant="ghost" size="icon-xs" aria-label="Descer" disabled={i === lista.length - 1 || aMover} onClick={() => trocar(i, 1)}>
                      <ArrowDown />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon-xs"
                      aria-label={`Renomear ${p.nome}`}
                      onClick={() => {
                        gravar.editar.reset()
                        setNome(p.nome)
                        setEdicao({ tipo: 'editar', paragem: p })
                      }}
                    >
                      <Pencil />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon-xs"
                      aria-label={`Apagar ${p.nome}`}
                      onClick={() => {
                        gravar.apagar.reset()
                        setAApagar(p)
                      }}
                    >
                      <Trash2 />
                    </Button>
                  </li>
                ))}
              </ol>
            )}
          </CardContent>
        </Card>
      </div>

      <DialogoFormulario
        aberto={edicao !== null}
        aoMudar={(v) => !v && setEdicao(null)}
        titulo={edicao?.tipo === 'nova' ? `Paragem ${lista.length + 1}` : 'Renomear paragem'}
        descricao={edicao?.tipo === 'nova' ? 'Fica no fim do percurso; pode mudar a ordem depois.' : undefined}
        erro={gravarParagem.error}
        aGuardar={gravarParagem.isPending}
        aoSubmeter={guardarParagem}
      >
        <Campo rotulo="Nome da paragem" placeholder="Largo da Mutamba" autoFocus value={nome} onChange={(e) => setNome(e.target.value)} erro={erroParagem?.campo('nome')} />
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aApagar !== null}
        aoMudar={(v) => !v && setAApagar(null)}
        titulo={`Apagar a paragem ${aApagar?.nome}?`}
        descricao="As paragens seguintes recuam uma posição. Uma paragem com estudantes não pode ser apagada."
        erro={gravar.apagar.error}
        aExecutar={gravar.apagar.isPending}
        aoConfirmar={() => aApagar && gravar.apagar.mutate(aApagar.id, { onSuccess: () => (toast.success('Paragem apagada.'), setAApagar(null)) })}
      />
    </div>
  )
}
