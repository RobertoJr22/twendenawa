import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ReactNode } from 'react'
import { MemoryRouter } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AuthProvider, CHAVE_EU } from '@/auth/AuthProvider'
import type { Utilizador } from '@/lib/tipos'
import { Catalogo } from '@/paginas/admin/Catalogo'
import { Escolas } from '@/paginas/admin/Escolas'
import { Utilizadores } from '@/paginas/admin/Utilizadores'

const admin = { id: 1, nome: 'Admin', papel: 'admin', ativo: true, pode_iniciar_sessao: true } as Utilizador

const json = (status: number, corpo: unknown) =>
  status === 204 ? new Response(null, { status }) : new Response(JSON.stringify(corpo), { status, headers: { 'Content-Type': 'application/json' } })

const pagina = <T,>(data: T[]) => ({ data, links: {}, meta: { current_page: 1, last_page: 1, per_page: 20, total: data.length, from: 1, to: data.length } })

/** Respostas por "MÉTODO /caminho" (sem a query string); [estado, corpo] para outros estados. */
function montar(ui: ReactNode, rotas: Record<string, unknown>) {
  const fetch = vi.fn(async (url: string, opcoes?: RequestInit) => {
    const caminho = String(url).replace(/^.*\/v1/, '').split('?')[0]
    const chave = `${opcoes?.method ?? 'GET'} ${caminho}`
    if (caminho === '/auth/eu') return json(200, { data: admin })
    if (!(chave in rotas)) throw new Error(`Pedido inesperado: ${chave}`)
    const r = rotas[chave]
    return Array.isArray(r) && typeof r[0] === 'number' ? json(r[0], r[1]) : json(200, r)
  })
  vi.stubGlobal('fetch', fetch)
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  queryClient.setQueryData(CHAVE_EU, admin)
  render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <MemoryRouter>{ui}</MemoryRouter>
      </AuthProvider>
    </QueryClientProvider>,
  )
  return fetch
}

const corpoDo = (fetch: ReturnType<typeof montar>, metodo: string) => {
  const pedido = fetch.mock.calls.find(([, o]) => o?.method === metodo)!
  return { url: String(pedido[0]), corpo: pedido[1]!.body ? JSON.parse(String(pedido[1]!.body)) : undefined }
}

describe('administração', () => {
  beforeEach(() => localStorage.setItem('twendenawa.token', '1|t'))
  afterEach(() => {
    vi.unstubAllGlobals()
    localStorage.clear()
  })

  it('cria uma escola com o primeiro gestor e mostra o erro de validação no campo do gestor', async () => {
    const fetch = montar(<Escolas />, {
      'GET /admin/escolas': pagina([]),
      'GET /catalogo/municipios': { data: [] },
      'POST /admin/escolas': [422, { message: 'O email do gestor já está a ser usado.', errors: { 'gestor.email': ['O email do gestor já está a ser usado.'] } }],
    })

    expect(await screen.findByText('Ainda não há escolas.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: /Nova escola/ }))
    const dialogo = await screen.findByRole('dialog')
    await userEvent.type(within(dialogo).getByLabelText('Nome da escola'), 'Colégio Kilamba')
    await userEvent.type(within(dialogo).getByLabelText('Telefone'), '+244923000000')
    await userEvent.type(within(dialogo).getByLabelText('Nome do gestor'), 'Marta Neto')
    await userEvent.type(within(dialogo).getByLabelText('Email do gestor'), 'marta@kilamba.ao')
    await userEvent.type(within(dialogo).getByLabelText('Senha inicial'), 'segredo123')
    await userEvent.click(within(dialogo).getByRole('button', { name: 'Criar escola' }))

    expect(await within(dialogo).findByText('O email do gestor já está a ser usado.')).toBeInTheDocument()
    const { corpo } = corpoDo(fetch, 'POST')
    expect(corpo).toMatchObject({
      nome: 'Colégio Kilamba',
      telefone: '+244923000000',
      email: null,
      gestor: { nome: 'Marta Neto', email: 'marta@kilamba.ao', password: 'segredo123' },
    })
    expect(corpo.gestor).not.toHaveProperty('cargo') // campos opcionais vazios não vão
  })

  it('desactiva uma conta e não deixa o admin desactivar a sua', async () => {
    const rosa = { id: 9, nome: 'Rosa', papel: 'encarregado', papel_rotulo: 'Encarregado', ativo: true, pode_iniciar_sessao: true, criado_em: null }
    const fetch = montar(<Utilizadores />, {
      'GET /admin/utilizadores': pagina([{ ...admin, papel_rotulo: 'Administrador', criado_em: null }, rosa]),
      'PATCH /admin/utilizadores/9/estado': { data: { ...rosa, ativo: false } },
    })

    expect(await screen.findByText('Rosa')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Desactivar Admin' })).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'Desactivar Rosa' }))
    await userEvent.click(within(await screen.findByRole('dialog')).getByRole('button', { name: 'Desactivar' }))

    await vi.waitFor(() => expect(corpoDo(fetch, 'PATCH').corpo).toEqual({ ativo: false }))
  })

  it('acrescenta um distrito ao município escolhido e mostra o 409 ao apagar o que está em uso', async () => {
    const fetch = montar(<Catalogo />, {
      'GET /catalogo/municipios': { data: [{ id: 1, nome: 'Luanda' }] },
      'GET /catalogo/municipios/1/distritos': { data: [{ id: 4, nome: 'Maianga', municipio_id: 1 }] },
      'POST /admin/catalogo/distritos': [201, { data: { id: 5, nome: 'Ingombota', municipio_id: 1 } }],
      'DELETE /admin/catalogo/distritos/4': [409, { message: 'Este item está a ser usado e não pode ser apagado.' }],
    })

    await userEvent.click(await screen.findByRole('button', { name: 'Luanda' }))
    await userEvent.type(await screen.findByLabelText('Novo distrito'), 'Ingombota')
    await userEvent.click(screen.getByRole('button', { name: 'Acrescentar distrito' }))
    await vi.waitFor(() => expect(corpoDo(fetch, 'POST').corpo).toEqual({ nome: 'Ingombota', municipio_id: 1 }))

    await userEvent.click(screen.getByRole('button', { name: 'Apagar Maianga' }))
    const dialogo = await screen.findByRole('dialog')
    await userEvent.click(within(dialogo).getByRole('button', { name: 'Apagar' }))
    expect(await within(dialogo).findByText('Este item está a ser usado e não pode ser apagado.')).toBeInTheDocument()
  })
})
