import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { toast } from 'sonner'
import { CHAVE_EU, useUtilizador } from '@/auth/AuthProvider'
import { Campo, CampoLivre } from '@/components/Campo'
import { Cabecalho } from '@/components/Cabecalho'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { api, ApiError, mensagemDeErro } from '@/lib/api'
import type { Recurso, Utilizador } from '@/lib/tipos'

function DadosPessoais() {
  const utilizador = useUtilizador()
  const queryClient = useQueryClient()
  const perfil = utilizador.motorista ?? utilizador.estudante ?? utilizador.encarregado
  const comSexo = utilizador.papel === 'estudante' || utilizador.papel === 'encarregado'
  const comMorada = comSexo || utilizador.papel === 'motorista'

  const [dados, setDados] = useState({
    nome: utilizador.nome,
    username: utilizador.username ?? '',
    telefone: utilizador.telefone ?? '',
    endereco: (perfil?.endereco as string | null | undefined) ?? '',
    sexo: ((perfil as { sexo?: string } | undefined)?.sexo as string | undefined) ?? '',
    carta_validade: (utilizador.motorista?.carta_validade as string | null | undefined) ?? '',
  })

  const guardar = useMutation({
    mutationFn: () => {
      const corpo: Record<string, string | null> = { nome: dados.nome, username: dados.username, telefone: dados.telefone || null }
      if (comMorada) corpo.endereco = dados.endereco || null
      if (comSexo && dados.sexo) corpo.sexo = dados.sexo
      if (utilizador.papel === 'motorista' && dados.carta_validade) corpo.carta_validade = dados.carta_validade
      return api.patch<Recurso<Utilizador>>('/auth/eu', corpo)
    },
    onSuccess: ({ data }) => {
      queryClient.setQueryData(CHAVE_EU, data)
      toast.success('Dados guardados.')
    },
  })

  const erro = guardar.error instanceof ApiError ? guardar.error : null
  const mudar = (campo: keyof typeof dados) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))

  return (
    <Card>
      <CardHeader>
        <CardTitle>Dados pessoais</CardTitle>
        <CardDescription>
          {utilizador.papel_rotulo}
          {utilizador.email && ` · ${utilizador.email}`}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          className="grid gap-4 sm:grid-cols-2"
          onSubmit={(e: FormEvent) => {
            e.preventDefault()
            guardar.mutate()
          }}
        >
          <Campo rotulo="Nome completo" className="sm:col-span-2" value={dados.nome} onChange={mudar('nome')} erro={erro?.campo('nome')} />
          <Campo rotulo="Nome de utilizador" value={dados.username} onChange={mudar('username')} erro={erro?.campo('username')} />
          <Campo rotulo="Telefone" type="tel" value={dados.telefone} onChange={mudar('telefone')} erro={erro?.campo('telefone')} />
          {comSexo && (
            <CampoLivre rotulo="Sexo" erro={erro?.campo('sexo')}>
              <Select value={dados.sexo} onValueChange={(v) => setDados((d) => ({ ...d, sexo: v }))}>
                <SelectTrigger className="w-full">
                  <SelectValue placeholder="Escolha" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="F">Feminino</SelectItem>
                  <SelectItem value="M">Masculino</SelectItem>
                </SelectContent>
              </Select>
            </CampoLivre>
          )}
          {utilizador.papel === 'motorista' && (
            <Campo rotulo="Validade da carta" type="date" value={dados.carta_validade} onChange={mudar('carta_validade')} erro={erro?.campo('carta_validade')} />
          )}
          {comMorada && <Campo rotulo="Morada" className="sm:col-span-2" value={dados.endereco} onChange={mudar('endereco')} erro={erro?.campo('endereco')} />}
          {guardar.error && !erro?.status && <p className="text-sm text-destructive sm:col-span-2">{mensagemDeErro(guardar.error)}</p>}
          {erro && erro.status !== 422 && <p className="text-sm text-destructive sm:col-span-2">{erro.message}</p>}
          <div className="sm:col-span-2">
            <Button type="submit" disabled={guardar.isPending}>
              {guardar.isPending ? 'A guardar…' : 'Guardar'}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

function MudarSenha() {
  const vazio = { senha_actual: '', password: '', password_confirmation: '' }
  const [dados, setDados] = useState(vazio)

  const mudarSenha = useMutation({
    mutationFn: () => api.put('/auth/eu/senha', dados),
    onSuccess: () => {
      setDados(vazio)
      toast.success('Senha alterada.')
    },
  })

  const erro = mudarSenha.error instanceof ApiError ? mudarSenha.error : null
  const mudar = (campo: keyof typeof dados) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))

  return (
    <Card>
      <CardHeader>
        <CardTitle>Mudar a senha</CardTitle>
      </CardHeader>
      <CardContent>
        <form
          className="grid gap-4"
          onSubmit={(e: FormEvent) => {
            e.preventDefault()
            mudarSenha.mutate()
          }}
        >
          <Campo rotulo="Senha actual" type="password" autoComplete="current-password" value={dados.senha_actual} onChange={mudar('senha_actual')} erro={erro?.campo('senha_actual')} />
          <Campo rotulo="Nova senha" type="password" autoComplete="new-password" value={dados.password} onChange={mudar('password')} erro={erro?.campo('password')} />
          <Campo rotulo="Confirmar nova senha" type="password" autoComplete="new-password" value={dados.password_confirmation} onChange={mudar('password_confirmation')} />
          <div>
            <Button type="submit" variant="outline" disabled={mudarSenha.isPending || !dados.senha_actual || !dados.password}>
              Mudar senha
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  )
}

export function Perfil() {
  return (
    <div className="grid gap-6">
      <Cabecalho titulo="O meu perfil" />
      <div className="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <DadosPessoais />
        <MudarSenha />
      </div>
    </div>
  )
}
