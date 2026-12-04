import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AuthProvider } from '@/auth/AuthProvider'
import { SoConvidados } from '@/auth/Guardas'
import { Entrar } from './Entrar'

function montar() {
  const router = createMemoryRouter(
    [
      { element: <SoConvidados />, children: [{ path: '/entrar', element: <Entrar /> }] },
      { path: '/escola', element: <p>Painel da escola</p> },
    ],
    { initialEntries: ['/entrar'] },
  )
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <RouterProvider router={router} />
      </AuthProvider>
    </QueryClientProvider>,
  )
}

const json = (status: number, corpo: unknown) =>
  new Response(JSON.stringify(corpo), { status, headers: { 'Content-Type': 'application/json' } })

describe('página de login', () => {
  beforeEach(() => localStorage.clear())
  afterEach(() => vi.unstubAllGlobals())

  it('mostra o erro da API junto ao campo', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(json(422, { message: 'x', errors: { login: ['Credenciais inválidas.'] } })))
    montar()

    await userEvent.type(await screen.findByLabelText('Email ou nome de utilizador'), 'gestor')
    await userEvent.type(screen.getByLabelText('Senha'), 'errada')
    await userEvent.click(screen.getByRole('button', { name: 'Entrar' }))

    expect(await screen.findByText('Credenciais inválidas.')).toBeInTheDocument()
  })

  it('guarda o token e leva o gestor ao painel da escola', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        json(200, { data: { token: '1|ok', tipo_token: 'Bearer', utilizador: { id: 2, nome: 'Gestor', papel: 'gestor_escola' } } }),
      ),
    )
    montar()

    await userEvent.type(await screen.findByLabelText('Email ou nome de utilizador'), 'gestor@twendenawa.test')
    await userEvent.type(screen.getByLabelText('Senha'), 'password')
    await userEvent.click(screen.getByRole('button', { name: 'Entrar' }))

    expect(await screen.findByText('Painel da escola')).toBeInTheDocument()
    expect(localStorage.getItem('twendenawa.token')).toBe('1|ok')
  })
})
