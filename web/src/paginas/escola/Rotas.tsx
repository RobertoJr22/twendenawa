import { ChevronRight, MapPinned, Plus } from 'lucide-react'
import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { toast } from 'sonner'
import { Cabecalho } from '@/components/Cabecalho'
import { Campo } from '@/components/Campo'
import { DialogoFormulario } from '@/components/Dialogos'
import { EstadoConsulta } from '@/components/EstadoConsulta'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { useDaEscola, useGravarNaEscola } from '@/escola/hooks'
import { ApiError } from '@/lib/api'
import type { Rota } from '@/lib/tipos'

export function Rotas() {
  const rotas = useDaEscola<Rota[]>('rotas')
  const { criar } = useGravarNaEscola<Rota>('rotas')
  const navigate = useNavigate()
  const [novo, setNovo] = useState(false)
  const [dados, setDados] = useState({ nome: '', descricao: '' })
  const erro = criar.error instanceof ApiError ? criar.error : null

  return (
    <div className="grid gap-6">
      <Cabecalho
        titulo="Rotas e paragens"
        descricao="Cada rota é um percurso com paragens por ordem. Os estudantes ficam associados a uma paragem."
        accoes={
          <Button
            onClick={() => {
              criar.reset()
              setDados({ nome: '', descricao: '' })
              setNovo(true)
            }}
          >
            <Plus /> Nova rota
          </Button>
        }
      />

      <EstadoConsulta consulta={rotas} icone={MapPinned} vazio="Ainda não criou rotas.">
        {(lista) => (
          <div className="grid gap-3 sm:grid-cols-2">
            {lista.map((r) => (
              <Link key={r.id} to={`/escola/rotas/${r.id}`}>
                <Card className="flex-row items-center gap-3 p-4 transition-colors hover:bg-muted/50">
                  <MapPinned className="size-5 text-primary" />
                  <div className="grid flex-1 gap-0.5">
                    <span className="font-medium">
                      {r.nome} {!r.ativo && <Badge variant="outline">Inactiva</Badge>}
                    </span>
                    <span className="text-sm text-muted-foreground">
                      {r.total_paragens === 1 ? '1 paragem' : `${r.total_paragens ?? 0} paragens`}
                      {r.descricao && ` · ${r.descricao}`}
                    </span>
                  </div>
                  <ChevronRight className="size-4 text-muted-foreground" />
                </Card>
              </Link>
            ))}
          </div>
        )}
      </EstadoConsulta>

      <DialogoFormulario
        aberto={novo}
        aoMudar={setNovo}
        titulo="Nova rota"
        descricao="Depois de criar, marque as paragens no mapa."
        erro={criar.error}
        aGuardar={criar.isPending}
        rotuloGuardar="Criar e abrir o mapa"
        aoSubmeter={() =>
          criar.mutate(
            { nome: dados.nome, descricao: dados.descricao || null },
            {
              onSuccess: ({ data }) => {
                toast.success('Rota criada.')
                navigate(`/escola/rotas/${data.id}`)
              },
            },
          )
        }
      >
        <Campo rotulo="Nome" placeholder="Rota Alvalade" value={dados.nome} onChange={(e) => setDados({ ...dados, nome: e.target.value })} erro={erro?.campo('nome')} />
        <div className="grid gap-1.5">
          <Label htmlFor="rota-descricao">Descrição (opcional)</Label>
          <Textarea id="rota-descricao" value={dados.descricao} onChange={(e) => setDados({ ...dados, descricao: e.target.value })} />
        </div>
      </DialogoFormulario>
    </div>
  )
}
