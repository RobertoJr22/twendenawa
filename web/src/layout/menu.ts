import {
  Bell,
  Building2,
  Bus,
  CalendarX,
  Clock,
  History,
  LayoutDashboard,
  type LucideIcon,
  Map as MapIcon,
  MapPinned,
  Route,
  ShieldCheck,
  Tags,
  UserCog,
  UserPlus,
  Users,
} from 'lucide-react'
import type { Papel } from '@/lib/tipos'

export interface ItemMenu {
  para: string
  rotulo: string
  icone: LucideIcon
}

/** Página inicial de cada papel (para onde vai depois do login). */
export const INICIO: Record<Papel, string> = {
  admin: '/admin/escolas',
  gestor_escola: '/escola',
  motorista: '/motorista',
  estudante: '/estudante',
  encarregado: '/encarregado',
}

const comuns: ItemMenu[] = [
  { para: '/ligacoes', rotulo: 'Ligações', icone: UserPlus },
  { para: '/notificacoes', rotulo: 'Notificações', icone: Bell },
]

export const MENUS: Record<Papel, ItemMenu[]> = {
  admin: [
    { para: '/admin/escolas', rotulo: 'Escolas', icone: Building2 },
    { para: '/admin/utilizadores', rotulo: 'Utilizadores', icone: Users },
    { para: '/admin/catalogo', rotulo: 'Catálogo', icone: Tags },
    { para: '/notificacoes', rotulo: 'Notificações', icone: Bell },
  ],
  gestor_escola: [
    { para: '/escola', rotulo: 'Painel', icone: LayoutDashboard },
    { para: '/escola/viagens', rotulo: 'Viagens', icone: MapIcon },
    { para: '/escola/matriculas', rotulo: 'Estudantes', icone: Users },
    { para: '/escola/motoristas', rotulo: 'Motoristas', icone: ShieldCheck },
    { para: '/escola/atribuicoes', rotulo: 'Atribuições', icone: Route },
    { para: '/escola/rotas', rotulo: 'Rotas e paragens', icone: MapPinned },
    { para: '/escola/turnos', rotulo: 'Turnos', icone: Clock },
    { para: '/escola/veiculos', rotulo: 'Veículos', icone: Bus },
    { para: '/escola/gestores', rotulo: 'Gestores', icone: UserCog },
    ...comuns,
  ],
  motorista: [
    { para: '/motorista', rotulo: 'Viagem de hoje', icone: Bus },
    { para: '/motorista/viagens', rotulo: 'Histórico', icone: History },
    ...comuns,
  ],
  estudante: [
    { para: '/estudante', rotulo: 'Viagem actual', icone: MapIcon },
    { para: '/estudante/viagens', rotulo: 'Histórico', icone: History },
    { para: '/estudante/ausencias', rotulo: 'Ausências', icone: CalendarX },
    ...comuns,
  ],
  encarregado: [
    { para: '/encarregado', rotulo: 'Os meus estudantes', icone: Users },
    ...comuns,
  ],
}
