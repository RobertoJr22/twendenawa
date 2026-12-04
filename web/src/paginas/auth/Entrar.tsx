import { useState, type FormEvent } from 'react'
import { Link, useLocation, useNavigate } from 'react-router'
import { useAuth } from '@/auth/AuthProvider'
import { Campo } from '@/components/Campo'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { INICIO } from '@/layout/menu'
import { ApiError, mensagemDeErro } from '@/lib/api'
import { MolduraConvidado } from './MolduraConvidado'

export function Entrar() {
  const { entrar } = useAuth()
  const navigate = useNavigate()
  const local = useLocation()
  const [login, setLogin] = useState('')
  const [password, setPassword] = useState('')
  const [erro, setErro] = useState<unknown>(null)
  const [aEnviar, setAEnviar] = useState(false)

  async function submeter(e: FormEvent) {
    e.preventDefault()
    setErro(null)
    setAEnviar(true)
    try {
      const utilizador = await entrar(login.trim(), password)
      const de = (local.state as { de?: string } | null)?.de
      navigate(de ?? INICIO[utilizador.papel], { replace: true })
    } catch (err) {
      setErro(err)
      setAEnviar(false)
    }
  }

  const erroApi = erro instanceof ApiError ? erro : null
  const erroGeral = erro && !erroApi?.campo('login') && !erroApi?.campo('password') ? mensagemDeErro(erro) : null

  return (
    <MolduraConvidado titulo="Entrar" descricao="Use o seu email ou nome de utilizador.">
      <form onSubmit={submeter} className="grid gap-4" noValidate>
        {erroGeral && (
          <Alert variant="destructive">
            <AlertDescription>{erroGeral}</AlertDescription>
          </Alert>
        )}
        <Campo
          rotulo="Email ou nome de utilizador"
          autoComplete="username"
          autoFocus
          required
          value={login}
          onChange={(e) => setLogin(e.target.value)}
          erro={erroApi?.campo('login')}
        />
        <Campo
          rotulo="Senha"
          type="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          erro={erroApi?.campo('password')}
        />
        <Button type="submit" disabled={aEnviar || !login || !password}>
          {aEnviar ? 'A entrar…' : 'Entrar'}
        </Button>
        <p className="text-center text-sm text-muted-foreground">
          Ainda não tem conta?{' '}
          <Link to="/registo" className="font-medium text-primary hover:underline">
            Criar conta
          </Link>
        </p>
      </form>
    </MolduraConvidado>
  )
}
