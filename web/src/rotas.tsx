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
              { index: true, element: <EmBreve titulo="Painel" subfase="8.3" /> },
              ...porFazer([
                ['viagens', 'Viagens', '8.4'],
                ['matriculas', 'Estudantes', '8.3'],
                ['motoristas', 'Motoristas', '8.3'],
                ['atribuicoes', 'Atribuições', '8.3'],
                ['rotas', 'Rotas e paragens', '8.3'],
                ['turnos', 'Turnos', '8.3'],
                ['veiculos', 'Veículos', '8.3'],
                ['gestores', 'Gestores', '8.3'],
              ]),
            ],
          },
          {
            path: 'motorista',
            element: <ExigePapel papeis={['motorista']} />,
            children: [
              { index: true, element: <EmBreve titulo="Viagem de hoje" subfase="8.4" /> },
              ...porFazer([['viagens', 'Histórico', '8.4']]),
            ],
          },
          {
            path: 'estudante',
            element: <ExigePapel papeis={['estudante']} />,
            children: [
              { index: true, element: <EmBreve titulo="Viagem actual" subfase="8.5" /> },
              ...porFazer([
                ['viagens', 'Histórico', '8.5'],
                ['ausencias', 'Ausências', '8.5'],
              ]),
            ],
          },
          {
            path: 'encarregado',
            element: <ExigePapel papeis={['encarregado']} />,
            children: [{ index: true, element: <EmBreve titulo="Os meus estudantes" subfase="8.5" /> }],
          },
          { path: '*', element: <NaoEncontrada /> },
        ],
      },
    ],
  },
])
