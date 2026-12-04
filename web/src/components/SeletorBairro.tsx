import { useQuery } from '@tanstack/react-query'
import { CampoLivre } from '@/components/Campo'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { api } from '@/lib/api'
import type { ItemCatalogo, Recurso } from '@/lib/tipos'

export interface Localizacao {
  municipio_id: string
  distrito_id: string
  bairro_id: string
}

function useCatalogo(caminho: string | null) {
  return useQuery({
    queryKey: ['catalogo', caminho],
    queryFn: async () => (await api.get<Recurso<ItemCatalogo[]>>(`/catalogo/${caminho}`)).data,
    enabled: !!caminho,
    staleTime: 10 * 60_000,
  })
}

function Lista({ rotulo, valor, itens, aoMudar, desactivado, erro }: { rotulo: string; valor: string; itens?: ItemCatalogo[]; aoMudar: (v: string) => void; desactivado?: boolean; erro?: string }) {
  return (
    <CampoLivre rotulo={rotulo} erro={erro}>
      <Select value={valor} onValueChange={aoMudar} disabled={desactivado}>
        <SelectTrigger className="w-full" aria-invalid={erro ? true : undefined}>
          <SelectValue placeholder="Escolha" />
        </SelectTrigger>
        <SelectContent>
          {itens?.map((i) => (
            <SelectItem key={i.id} value={String(i.id)}>
              {i.nome}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
    </CampoLivre>
  )
}

/** Município → distrito → bairro (catálogo público da API). */
export function SeletorBairro({ valor, aoMudar, erro }: { valor: Localizacao; aoMudar: (v: Localizacao) => void; erro?: string }) {
  const municipios = useCatalogo('municipios')
  const distritos = useCatalogo(valor.municipio_id ? `municipios/${valor.municipio_id}/distritos` : null)
  const bairros = useCatalogo(valor.distrito_id ? `distritos/${valor.distrito_id}/bairros` : null)

  return (
    <div className="grid gap-4 sm:grid-cols-3">
      <Lista rotulo="Município" valor={valor.municipio_id} itens={municipios.data} aoMudar={(v) => aoMudar({ municipio_id: v, distrito_id: '', bairro_id: '' })} />
      <Lista
        rotulo="Distrito"
        valor={valor.distrito_id}
        itens={distritos.data}
        desactivado={!valor.municipio_id}
        aoMudar={(v) => aoMudar({ ...valor, distrito_id: v, bairro_id: '' })}
      />
      <Lista rotulo="Bairro" valor={valor.bairro_id} itens={bairros.data} desactivado={!valor.distrito_id} erro={erro} aoMudar={(v) => aoMudar({ ...valor, bairro_id: v })} />
    </div>
  )
}
