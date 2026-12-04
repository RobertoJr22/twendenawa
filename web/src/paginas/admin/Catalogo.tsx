import { ChevronRight, Pencil, Plus, Trash2 } from 'lucide-react'
import { type FormEvent, useState } from 'react'
import { toast } from 'sonner'
import { type TipoCatalogo, useGerirCatalogo } from '@/admin/hooks'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoConfirmar, DialogoFormulario, ErroGeral } from '@/components/Dialogos'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Skeleton } from '@/components/ui/skeleton'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { ApiError } from '@/lib/api'
import { useCatalogo } from '@/lib/catalogo'
import type { ItemCatalogo } from '@/lib/tipos'
import { cn } from '@/lib/utils'

interface PropsColuna {
  titulo: string
  /** Singular, para os textos ("Novo distrito", "Renomear distrito"). */
  item: string
  feminino?: boolean
  tipo: TipoCatalogo
  /** Caminho do catálogo público; null enquanto o pai não está escolhido. */
  caminho: string | null
  /** Coluna do pai e o seu id (ex.: municipio_id), para criar dentro dele. */
  pai?: { campo: string; id: number | null; nome?: string }
  seleccionado?: number | null
  aoSeleccionar?: (item: ItemCatalogo) => void
}

/** Uma lista do catálogo: escolher um item (para ver os filhos), acrescentar, renomear e apagar. */
function Coluna({ titulo, item, feminino, tipo, caminho, pai, seleccionado, aoSeleccionar }: PropsColuna) {
  const rotuloNovo = `${feminino ? 'Nova' : 'Novo'} ${item}`
  const itens = useCatalogo(caminho)
  const { criar, renomear, apagar } = useGerirCatalogo(tipo)
  const [novo, setNovo] = useState('')
  const [aRenomear, setARenomear] = useState<ItemCatalogo | null>(null)
  const [nome, setNome] = useState('')
  const [aApagar, setAApagar] = useState<ItemCatalogo | null>(null)
  const erroNovo = criar.error instanceof ApiError ? criar.error : null
  const erroRenomear = renomear.error instanceof ApiError ? renomear.error : null

  function acrescentar(e: FormEvent) {
    e.preventDefault()
    if (!novo.trim()) return
    criar.mutate(pai ? { nome: novo.trim(), [pai.campo]: pai.id! } : { nome: novo.trim() }, {
      onSuccess: () => {
        toast.success(`«${novo.trim()}» acrescentado ao catálogo.`)
        setNovo('')
      },
    })
  }

  return (
    <Card className="gap-3">
      <CardHeader>
        <CardTitle>{titulo}</CardTitle>
        {pai?.nome && <p className="text-sm text-muted-foreground">de {pai.nome}</p>}
      </CardHeader>
      <CardContent className="grid gap-3">
        {!caminho ? (
          <p className="text-sm text-muted-foreground">Escolha primeiro à esquerda.</p>
        ) : (
          <>
            <form onSubmit={acrescentar} className="grid gap-1.5" noValidate>
              <div className="flex gap-2">
                <Input
                  placeholder={rotuloNovo}
                  aria-label={rotuloNovo}
                  value={novo}
                  aria-invalid={erroNovo ? true : undefined}
                  onChange={(e) => {
                    setNovo(e.target.value)
                    if (criar.error) criar.reset()
                  }}
                />
                <Button type="submit" variant="outline" size="icon" aria-label={`Acrescentar ${item}`} disabled={criar.isPending}>
                  <Plus />
                </Button>
              </div>
              {erroNovo && <p className="text-sm text-destructive">{erroNovo.campo('nome') ?? erroNovo.message}</p>}
            </form>

            {itens.isPending ? (
              <div className="grid gap-1">
                {[1, 2, 3].map((i) => (
                  <Skeleton key={i} className="h-9" />
                ))}
              </div>
            ) : itens.data?.length === 0 ? (
              <p className="text-sm text-muted-foreground">Ainda vazio.</p>
            ) : (
              <ul className="grid max-h-[28rem] gap-0.5 overflow-y-auto">
                {itens.data?.map((i) => (
                  <li
                    key={i.id}
                    className={cn('group flex items-center gap-1 rounded-md pr-1 text-sm', seleccionado === i.id ? 'bg-primary text-primary-foreground' : 'hover:bg-muted')}
                  >
                    {aoSeleccionar ? (
                      <button type="button" className="flex flex-1 items-center justify-between px-2 py-1.5 text-left" onClick={() => aoSeleccionar(i)}>
                        {i.nome}
                        <ChevronRight className="size-4 opacity-60" />
                      </button>
                    ) : (
                      <span className="flex-1 px-2 py-1.5">{i.nome}</span>
                    )}
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      aria-label={`Renomear ${i.nome}`}
                      onClick={() => {
                        renomear.reset()
                        setNome(i.nome)
                        setARenomear(i)
                      }}
                    >
                      <Pencil />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      aria-label={`Apagar ${i.nome}`}
                      onClick={() => {
                        apagar.reset()
                        setAApagar(i)
                      }}
                    >
                      <Trash2 />
                    </Button>
                  </li>
                ))}
              </ul>
            )}
            {itens.error && <ErroGeral erro={itens.error} />}
          </>
        )}
      </CardContent>

      <DialogoFormulario
        aberto={aRenomear !== null}
        aoMudar={(v) => !v && setARenomear(null)}
        titulo={`Renomear ${item}`}
        erro={renomear.error}
        aGuardar={renomear.isPending}
        aoSubmeter={() => aRenomear && renomear.mutate({ id: aRenomear.id, nome }, { onSuccess: () => (toast.success('Nome alterado.'), setARenomear(null)) })}
      >
        <Campo rotulo="Nome" value={nome} onChange={(e) => setNome(e.target.value)} erro={erroRenomear?.campo('nome')} />
      </DialogoFormulario>

      <DialogoConfirmar
        aberto={aApagar !== null}
        aoMudar={(v) => !v && setAApagar(null)}
        titulo={`Apagar ${aApagar?.nome}?`}
        descricao="Só é possível apagar o que não está a ser usado (por escolas, pessoas, veículos ou outros itens do catálogo)."
        erro={apagar.error}
        aExecutar={apagar.isPending}
        aoConfirmar={() =>
          aApagar &&
          apagar.mutate(aApagar.id, {
            onSuccess: () => {
              toast.success(`«${aApagar.nome}» apagado do catálogo.`)
              if (seleccionado === aApagar.id) aoSeleccionar?.(aApagar)
              setAApagar(null)
            },
          })
        }
      />
    </Card>
  )
}

function Localizacao() {
  const [municipio, setMunicipio] = useState<ItemCatalogo | null>(null)
  const [distrito, setDistrito] = useState<ItemCatalogo | null>(null)

  return (
    <div className="grid gap-4 lg:grid-cols-3">
      <Coluna
        titulo="Municípios"
        item="município"
        tipo="municipios"
        caminho="municipios"
        seleccionado={municipio?.id}
        aoSeleccionar={(m) => {
          setMunicipio(m.id === municipio?.id ? null : m)
          setDistrito(null)
        }}
      />
      <Coluna
        titulo="Distritos"
        item="distrito"
        tipo="distritos"
        caminho={municipio && `municipios/${municipio.id}/distritos`}
        pai={{ campo: 'municipio_id', id: municipio?.id ?? null, nome: municipio?.nome }}
        seleccionado={distrito?.id}
        aoSeleccionar={(d) => setDistrito(d.id === distrito?.id ? null : d)}
      />
      <Coluna
        titulo="Bairros"
        item="bairro"
        tipo="bairros"
        caminho={distrito && `distritos/${distrito.id}/bairros`}
        pai={{ campo: 'distrito_id', id: distrito?.id ?? null, nome: distrito?.nome }}
      />
    </div>
  )
}

function Viaturas() {
  const [marca, setMarca] = useState<ItemCatalogo | null>(null)

  return (
    <div className="grid gap-4 lg:grid-cols-3">
      <Coluna titulo="Marcas" item="marca" feminino tipo="marcas" caminho="marcas" seleccionado={marca?.id} aoSeleccionar={(m) => setMarca(m.id === marca?.id ? null : m)} />
      <Coluna titulo="Modelos" item="modelo" tipo="modelos" caminho={marca && `marcas/${marca.id}/modelos`} pai={{ campo: 'marca_id', id: marca?.id ?? null, nome: marca?.nome }} />
    </div>
  )
}

export function Catalogo() {
  return (
    <div className="grid gap-6">
      <Cabecalho titulo="Catálogo" descricao="As listas que aparecem nos formulários: onde ficam as escolas e as pessoas, e as marcas e modelos dos veículos." />
      <Tabs defaultValue="localizacao">
        <TabsList>
          <TabsTrigger value="localizacao">Localização</TabsTrigger>
          <TabsTrigger value="viaturas">Marcas e modelos</TabsTrigger>
        </TabsList>
        <TabsContent value="localizacao" className="pt-4">
          <Localizacao />
        </TabsContent>
        <TabsContent value="viaturas" className="pt-4">
          <Viaturas />
        </TabsContent>
      </Tabs>
    </div>
  )
}
