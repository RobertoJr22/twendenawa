import type { ReactNode } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router'
import { Logo } from '@/components/Logo'
import { INICIO } from '@/layout/menu'
import type { Papel } from '@/lib/tipos'
import { useAuth } from './AuthProvider'

function ACarregar() {
  return (
    <div className="grid min-h-svh place-items-center">
      <Logo alt="A carregar" className="size-12 animate-pulse rounded-xl" />
    </div>
  )
}

/** Só com sessão iniciada; sem sessão vai para o login e volta depois para onde estava. */
export function ExigeSessao() {
  const { utilizador, aCarregar } = useAuth()
  const local = useLocation()

  if (aCarregar) return <ACarregar />
  if (!utilizador) return <Navigate to="/entrar" replace state={{ de: local.pathname + local.search }} />
  return <Outlet />
}

/** Só para os papéis indicados; os outros vão para a sua página inicial. */
export function ExigePapel({ papeis, children }: { papeis: Papel[]; children?: ReactNode }) {
  const { utilizador } = useAuth()
  if (!utilizador || !papeis.includes(utilizador.papel)) {
    return <Navigate to={utilizador ? INICIO[utilizador.papel] : '/entrar'} replace />
  }
  return children ?? <Outlet />
}

/** Páginas de convidado (login, registo): quem já tem sessão vai para a sua página inicial. */
export function SoConvidados() {
  const { utilizador, aCarregar } = useAuth()
  const local = useLocation()
  if (aCarregar) return <ACarregar />
  // Depois do login, volta à página que pediu (guardada por ExigeSessao).
  const de = (local.state as { de?: string } | null)?.de
  if (utilizador) return <Navigate to={de ?? INICIO[utilizador.papel]} replace />
  return <Outlet />
}
