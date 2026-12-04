import { createBrowserRouter, Navigate } from 'react-router'
import { useAuth } from '@/auth/AuthProvider'
import { ExigePapel, ExigeSessao, SoConvidados } from '@/auth/Guardas'
import { AppLayout } from '@/layout/AppLayout'
import { INICIO } from '@/layout/menu'
import { Entrar } from '@/paginas/auth/Entrar'
import { Registo } from '@/paginas/auth/Registo'
import { EmBreve, NaoEncontrada } from '@/paginas/EmBreve'
import { Ligacoes } from '@/paginas/Ligacoes'
import { Notificacoes } from '@/paginas/Notificacoes'
import { Atribuicoes } from '@/paginas/escola/Atribuicoes'
import { Gestores } from '@/paginas/escola/Gestores'
import { Matriculas } from '@/paginas/escola/Matriculas'
import { Motoristas } from '@/paginas/escola/Motoristas'
import { Painel } from '@/paginas/escola/Painel'
import { Rotas } from '@/paginas/escola/Rotas'
import { Turnos } from '@/paginas/escola/Turnos'
import { Veiculos } from '@/paginas/escola/Veiculos'
import { Viagens } from '@/paginas/escola/Viagens'
import { Historico } from '@/paginas/motorista/Historico'
import { Estudantes } from '@/paginas/encarregado/Estudantes'
import { AusenciasEstudante, HistoricoEstudante } from '@/paginas/estudante/Paginas'
import { Perfil } from '@/paginas/Perfil'

function Inicio() {
  const { utilizador } = useAuth()
  return <Navigate to={utilizador ? INICIO[utilizador.papel] : '/entrar'} replace />
}

/** Páginas ainda por fazer: [caminho, título, sub-fase]. */
const porFazer = (lista: [string, string, string][]) =>
  lista.map(([path, titulo, subfase]) => ({ path, element: <EmBreve titulo={titulo} subfase={subfase} /> }))

export const router = createBrowserRouter([
  {
    element: <SoConvidados />,
    children: [
      { path: '/entrar', element: <Entrar /> },
      { path: '/registo', element: <Registo /> },
    ],
  },
  {
    element: <ExigeSessao />,
    children: [
      {
        element: <AppLayout />,
        children: [
          { index: true, element: <Inicio /> },
          { path: 'perfil', element: <Perfil /> },
          { path: 'notificacoes', element: <Notificacoes /> },
          { path: 'ligacoes', element: <Ligacoes /> },
          {
            path: 'admin',
            element: <ExigePapel papeis={['admin']} />,
            children: porFazer([
              ['escolas', 'Escolas', '8.6'],
              ['utilizadores', 'Utilizadores', '8.6'],
              ['catalogo', 'Catálogo', '8.6'],
            ]),
          },
          {
            path: 'escola',
            element: <ExigePapel papeis={['gestor_escola']} />,
            children: [
              { index: true, element: <Painel /> },
              { path: 'matriculas', element: <Matriculas /> },
              { path: 'motoristas', element: <Motoristas /> },
              { path: 'atribuicoes', element: <Atribuicoes /> },
              { path: 'rotas', element: <Rotas /> },
              { path: 'rotas/:rotaId', lazy: async () => ({ Component: (await import('@/paginas/escola/RotaDetalhe')).RotaDetalhe }) },
              { path: 'turnos', element: <Turnos /> },
              { path: 'veiculos', element: <Veiculos /> },
              { path: 'gestores', element: <Gestores /> },
              { path: 'viagens', element: <Viagens /> },
              { path: 'viagens/:viagemId', lazy: async () => ({ Component: (await import('@/paginas/escola/ViagemDetalhe')).ViagemDetalhe }) },
            ],
          },
          {
            path: 'motorista',
            element: <ExigePapel papeis={['motorista']} />,
            children: [
              // A viagem de hoje leva o mapa (Leaflet), por isso é carregada à parte.
              { index: true, lazy: async () => ({ Component: (await import('@/paginas/motorista/ViagemDeHoje')).ViagemDeHoje }) },
              { path: 'viagens', element: <Historico /> },
            ],
          },
          {
            path: 'estudante',
            element: <ExigePapel papeis={['estudante']} />,
            children: [
              { index: true, lazy: async () => ({ Component: (await import('@/paginas/estudante/ViagemActual')).ViagemActual }) },
              { path: 'viagens', element: <HistoricoEstudante /> },
              { path: 'ausencias', element: <AusenciasEstudante /> },
            ],
          },
          {
            path: 'encarregado',
            element: <ExigePapel papeis={['encarregado']} />,
            children: [
              { index: true, element: <Estudantes /> },
              { path: 'estudantes/:estudanteId', lazy: async () => ({ Component: (await import('@/paginas/encarregado/EstudanteDetalhe')).EstudanteDetalhe }) },
            ],
          },
          { path: '*', element: <NaoEncontrada /> },
        ],
      },
    ],
  },
])
