import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AuthProvider, CHAVE_EU } from '@/auth/AuthProvider'
import type { Utilizador } from '@/lib/tipos'
import { Turnos } from './Turnos'

const gestor = { id: 2, nome: 'Marta', papel: 'gestor_escola', escola: { id: 1, nome: 'Colégio', telefone: null, foto: null } } as Utilizador
const manha = { id: 5, nome: 'Manhã', hora_ida: '07:00', hora_regresso: '13:00', ativo: true }

const json = (status: number, corpo: unknown) => new Response(JSON.stringify(corpo), { status, headers: { 'Content-Type': 'application/json' } })

function montar(fetch: ReturnType<typeof vi.fn>) {
  vi.stubGlobal('fetch', fetch)
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  queryClient.setQueryData(CHAVE_EU, gestor)
  render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <MemoryRouter>
          <Turnos />
        </MemoryRouter>
      </AuthProvider>
    </QueryClientProvider>,
  )
}

describe('turnos da escola', () => {
  beforeEach(() => localStorage.setItem('twendenawa.token', '1|t'))
  afterEach(() => {
    vi.unstubAllGlobals()
    localStorage.clear()
  })

  it('lista os turnos da escola do gestor', async () => {
    const fetch = vi.fn(async (url: string) => json(200, { data: url.endsWith('/auth/eu') ? gestor : [manha] }))
    montar(fetch)

    expect(await screen.findByText('Manhã')).toBeInTheDocument()
    expect(fetch.mock.calls.some(([url]) => String(url).endsWith('/v1/escolas/1/turnos'))).toBe(true)
  })

  it('mostra o 409 da API quando o turno não pode ser apagado', async () => {
    const fetch = vi.fn(async (url: string, opcoes?: RequestInit) => {
      if (opcoes?.method === 'DELETE') return json(409, { message: 'O turno está em uso. Desactive-o em vez de apagar.' })
      return json(200, { data: url.endsWith('/auth/eu') ? gestor : [manha] })
    })
    montar(fetch)

    await userEvent.click(await screen.findByRole('button', { name: 'Apagar Manhã' }))
    const dialogo = await screen.findByRole('dialog')
    await userEvent.click(within(dialogo).getByRole('button', { name: 'Apagar' }))

    expect(await within(dialogo).findByText('O turno está em uso. Desactive-o em vez de apagar.')).toBeInTheDocument()
  })

  it('mostra os erros de validação junto aos campos', async () => {
    const fetch = vi.fn(async (url: string, opcoes?: RequestInit) => {
      if (opcoes?.method === 'POST') return json(422, { message: 'x', errors: { nome: ['Já existe um turno com este nome.'] } })
      return json(200, { data: url.endsWith('/auth/eu') ? gestor : [manha] })
    })
    montar(fetch)

    await userEvent.click(await screen.findByRole('button', { name: /Novo turno/ }))
    await userEvent.type(screen.getByLabelText('Nome'), 'Manhã')
    await userEvent.click(screen.getByRole('button', { name: 'Guardar' }))

    expect(await screen.findByText('Já existe um turno com este nome.')).toBeInTheDocument()
  })
})
