import { LogOut, Menu, UserRound } from 'lucide-react'
import { useState } from 'react'
import { Link, NavLink, Outlet, useNavigate } from 'react-router'
import { useUtilizador, useAuth } from '@/auth/AuthProvider'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/components/ui/sheet'
import { Logo } from '@/components/Logo'
import { iniciais } from '@/lib/formatos'
import { cn } from '@/lib/utils'
import { useNotificacoesEmDirecto } from '@/notificacoes/hooks'
import { SinoNotificacoes } from '@/notificacoes/SinoNotificacoes'
import { INICIO, MENUS } from './menu'

function Logotipo() {
  return (
    <span className="flex items-center gap-2 font-semibold tracking-tight">
      <Logo />
      Twendenawa
    </span>
  )
}

function Navegacao({ aoEscolher }: { aoEscolher?: () => void }) {
  const { papel } = useUtilizador()

  return (
    <nav className="flex flex-col gap-0.5" aria-label="Menu principal">
      {MENUS[papel].map(({ para, rotulo, icone: Icone }) => (
        <NavLink
          key={para}
          to={para}
          // Só é exacto quando outro item do menu vive por baixo dele (ex.: /escola e /escola/viagens);
          // assim "Os meus estudantes" continua marcado em /encarregado/estudantes/2.
          end={MENUS[papel].some((i) => i.para.startsWith(para + '/'))}
          onClick={aoEscolher}
          className={({ isActive }) =>
            cn(
              'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition-colors',
              isActive ? 'bg-primary text-primary-foreground' : 'text-foreground/80 hover:bg-muted',
            )
          }
        >
          <Icone className="size-4" />
          {rotulo}
        </NavLink>
      ))}
    </nav>
  )
}

function MenuDoUtilizador() {
  const utilizador = useUtilizador()
  const { sair } = useAuth()
  const navigate = useNavigate()

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" className="gap-2 px-1.5" aria-label="Conta">
          <Avatar className="size-7">
            {utilizador.foto && <AvatarImage src={utilizador.foto} alt="" />}
            <AvatarFallback className="bg-brand text-brand-foreground text-xs">{iniciais(utilizador.nome)}</AvatarFallback>
          </Avatar>
          <span className="hidden max-w-40 truncate text-sm sm:inline">{utilizador.nome}</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-56">
        <DropdownMenuLabel>
          <span className="block truncate">{utilizador.nome}</span>
          <span className="block text-xs font-normal text-muted-foreground">
            {utilizador.papel_rotulo}
            {utilizador.escola && ` · ${utilizador.escola.nome}`}
          </span>
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        <DropdownMenuItem onSelect={() => navigate('/perfil')}>
          <UserRound /> O meu perfil
        </DropdownMenuItem>
        <DropdownMenuItem
          onSelect={async () => {
            await sair()
            navigate('/entrar', { replace: true })
          }}
        >
          <LogOut /> Sair
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  )
}

/** Moldura da área autenticada: menu lateral (ou gaveta no telemóvel), sino e conta. */
export function AppLayout() {
  const utilizador = useUtilizador()
  const [menuAberto, setMenuAberto] = useState(false)
  useNotificacoesEmDirecto(utilizador.id)

  return (
    <div className="min-h-svh bg-muted/40 md:grid md:grid-cols-[15rem_1fr]">
      <aside className="hidden border-r bg-background md:flex md:flex-col md:gap-6 md:p-4">
        <Link to={INICIO[utilizador.papel]} className="px-2">
          <Logotipo />
        </Link>
        <Navegacao />
      </aside>

      <div className="flex min-w-0 flex-col">
        <header className="sticky top-0 z-30 flex h-14 items-center gap-2 border-b bg-background/95 px-3 backdrop-blur md:px-6">
          <Sheet open={menuAberto} onOpenChange={setMenuAberto}>
            <SheetTrigger asChild>
              <Button variant="ghost" size="icon" className="md:hidden" aria-label="Abrir menu">
                <Menu />
              </Button>
            </SheetTrigger>
            <SheetContent side="left" className="w-64 gap-6 p-4">
              <SheetTitle>
                <Logotipo />
              </SheetTitle>
              <Navegacao aoEscolher={() => setMenuAberto(false)} />
            </SheetContent>
          </Sheet>
          <Link to={INICIO[utilizador.papel]} className="md:hidden">
            <Logotipo />
          </Link>
          <div className="ml-auto flex items-center gap-1">
            <SinoNotificacoes />
            <MenuDoUtilizador />
          </div>
        </header>

        <main className="mx-auto w-full max-w-6xl flex-1 p-4 md:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
