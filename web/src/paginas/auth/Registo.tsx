import { Bus, GraduationCap, HeartHandshake } from 'lucide-react'
import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router'
import { useAuth } from '@/auth/AuthProvider'
import { Campo, CampoLivre } from '@/components/Campo'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { INICIO } from '@/layout/menu'
import { api, ApiError, mensagemDeErro } from '@/lib/api'
import type { Recurso, Sessao } from '@/lib/tipos'
import { cn } from '@/lib/utils'
import { MolduraConvidado } from './MolduraConvidado'

type PapelPublico = 'encarregado' | 'estudante' | 'motorista'

const PAPEIS: { valor: PapelPublico; rotulo: string; descricao: string; icone: typeof Bus }[] = [
  { valor: 'encarregado', rotulo: 'Encarregado', descricao: 'Acompanho os meus filhos', icone: HeartHandshake },
  { valor: 'estudante', rotulo: 'Estudante', descricao: 'Uso o transporte escolar', icone: GraduationCap },
  { valor: 'motorista', rotulo: 'Motorista', descricao: 'Conduzo para uma escola', icone: Bus },
]

/** Campos de cada papel, além dos comuns (ver RegistoRequest na API). */
const EXTRAS: Record<PapelPublico, string[]> = {
  encarregado: ['sexo', 'endereco'],
  estudante: ['data_nascimento', 'sexo', 'endereco'],
  motorista: ['data_nascimento', 'sexo', 'bi', 'carta_numero', 'carta_validade', 'endereco'],
}

export function Registo() {
  const { iniciarSessao } = useAuth()
  const navigate = useNavigate()
  const [papel, setPapel] = useState<PapelPublico>('encarregado')
  const [dados, setDados] = useState<Record<string, string>>({})
  const [erro, setErro] = useState<unknown>(null)
  const [aEnviar, setAEnviar] = useState(false)

  const valor = (campo: string) => dados[campo] ?? ''
  const mudar = (campo: string) => (e: { target: { value: string } }) => setDados((d) => ({ ...d, [campo]: e.target.value }))
  const erroApi = erro instanceof ApiError ? erro : null
  const erroDe = (campo: string) => erroApi?.campo(campo)
  const tem = (campo: string) => EXTRAS[papel].includes(campo)

  async function submeter(e: FormEvent) {
    e.preventDefault()
    setErro(null)
    setAEnviar(true)

    // Só envia os campos do papel escolhido e os que foram preenchidos.
    const permitidos = ['nome', 'username', 'email', 'telefone', 'password', 'password_confirmation', ...EXTRAS[papel]]
    const corpo = Object.fromEntries(Object.entries(dados).filter(([k, v]) => permitidos.includes(k) && v.trim() !== ''))

    try {
      const { data } = await api.post<Recurso<Sessao>>('/auth/registo', { ...corpo, papel, dispositivo: 'web' })
      iniciarSessao(data)
      navigate(INICIO[data.utilizador.papel], { replace: true })
    } catch (err) {
      setErro(err)
      setAEnviar(false)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    }
  }

  return (
    <MolduraConvidado titulo="Criar conta" descricao="As escolas são registadas pela equipa Twendenawa." largo>
      <form onSubmit={submeter} className="grid gap-5" noValidate>
        {erro !== null && (
          <Alert variant="destructive">
            <AlertDescription>
              {erroApi?.status === 422 ? 'Corrija os campos assinalados.' : mensagemDeErro(erro)}
            </AlertDescription>
          </Alert>
        )}

        <fieldset className="grid gap-2">
          <legend className="mb-2 text-sm font-medium">Sou…</legend>
          <div className="grid gap-2 sm:grid-cols-3" role="radiogroup">
            {PAPEIS.map(({ valor: v, rotulo, descricao, icone: Icone }) => (
              <button
                key={v}
                type="button"
                role="radio"
                aria-checked={papel === v}
                onClick={() => setPapel(v)}
                className={cn(
                  'flex flex-col items-start gap-1 rounded-lg border p-3 text-left transition-colors',
                  papel === v ? 'border-primary bg-primary/5 ring-2 ring-primary/30' : 'hover:bg-muted',
                )}
              >
                <Icone className="size-5 text-primary" />
                <span className="text-sm font-medium">{rotulo}</span>
                <span className="text-xs text-muted-foreground">{descricao}</span>
              </button>
            ))}
          </div>
          {erroDe('papel') && <p className="text-sm text-destructive">{erroDe('papel')}</p>}
        </fieldset>

        <div className="grid gap-4 sm:grid-cols-2">
          <Campo rotulo="Nome completo" className="sm:col-span-2" autoComplete="name" value={valor('nome')} onChange={mudar('nome')} erro={erroDe('nome')} />
          <Campo
            rotulo="Nome de utilizador"
            autoComplete="username"
            value={valor('username')}
            onChange={mudar('username')}
            erro={erroDe('username')}
            ajuda="Opcional. É por ele que a escola e a família o encontram."
          />
          <Campo rotulo="Email" type="email" autoComplete="email" value={valor('email')} onChange={mudar('email')} erro={erroDe('email')} />
          <Campo
            rotulo={papel === 'estudante' ? 'Telefone (opcional)' : 'Telefone'}
            type="tel"
            autoComplete="tel"
            placeholder="923 456 789"
            value={valor('telefone')}
            onChange={mudar('telefone')}
            erro={erroDe('telefone')}
          />
          {tem('data_nascimento') && (
            <Campo rotulo="Data de nascimento" type="date" value={valor('data_nascimento')} onChange={mudar('data_nascimento')} erro={erroDe('data_nascimento')} />
          )}
          {tem('sexo') && (
            <CampoLivre rotulo={papel === 'encarregado' ? 'Sexo (opcional)' : 'Sexo'} erro={erroDe('sexo')}>
              <Select value={valor('sexo')} onValueChange={(v) => setDados((d) => ({ ...d, sexo: v }))}>
                <SelectTrigger className="w-full" aria-invalid={erroDe('sexo') ? true : undefined}>
                  <SelectValue placeholder="Escolha" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="F">Feminino</SelectItem>
                  <SelectItem value="M">Masculino</SelectItem>
                </SelectContent>
              </Select>
            </CampoLivre>
          )}
          {tem('bi') && <Campo rotulo="Número do BI" placeholder="000000000LA000" value={valor('bi')} onChange={mudar('bi')} erro={erroDe('bi')} />}
          {tem('carta_numero') && (
            <Campo rotulo="Número da carta de condução" value={valor('carta_numero')} onChange={mudar('carta_numero')} erro={erroDe('carta_numero')} />
          )}
          {tem('carta_validade') && (
            <Campo rotulo="Validade da carta" type="date" value={valor('carta_validade')} onChange={mudar('carta_validade')} erro={erroDe('carta_validade')} />
          )}
          {tem('endereco') && (
            <Campo rotulo="Morada (opcional)" className="sm:col-span-2" autoComplete="street-address" value={valor('endereco')} onChange={mudar('endereco')} erro={erroDe('endereco')} />
          )}
          <Campo
            rotulo="Senha"
            type="password"
            autoComplete="new-password"
            value={valor('password')}
            onChange={mudar('password')}
            erro={erroDe('password')}
            ajuda="Pelo menos 8 caracteres, com letras e números."
          />
          <Campo rotulo="Confirmar senha" type="password" autoComplete="new-password" value={valor('password_confirmation')} onChange={mudar('password_confirmation')} />
        </div>

        <Button type="submit" disabled={aEnviar}>
          {aEnviar ? 'A criar conta…' : 'Criar conta'}
        </Button>
        <p className="text-center text-sm text-muted-foreground">
          Já tem conta?{' '}
          <Link to="/entrar" className="font-medium text-primary hover:underline">
            Entrar
          </Link>
        </p>
      </form>
    </MolduraConvidado>
  )
}
