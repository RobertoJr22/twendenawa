import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { ReactNode } from 'react'
import { MemoryRouter } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AuthProvider, CHAVE_EU } from '@/auth/AuthProvider'
import type { Utilizador } from '@/lib/tipos'
import { Estudantes } from '@/paginas/encarregado/Estudantes'
import { AcompanharViagem } from './AcompanharViagem'
import { AusenciasDoEstudante } from './AusenciasDoEstudante'

vi.mock('@/viagens/componentes', async (original) => ({ ...(await original<object>()), MapaViagem: () => <div data-testid="mapa" /> }))

const encarregado = { id: 4, nome: 'Rosa', papel: 'encarregado' } as Utilizador
const alvo = { tipo: 'encarregado', estudanteId: 7 } as const

const json = (status: number, corpo: unknown) =>
  status === 204 ? new Response(null, { status }) : new Response(JSON.stringify(corpo), { status, headers: { 'Content-Type': 'application/json' } })

/** Respostas por "MÉTODO /caminho" (sem a query string); [estado, corpo] para erros. */
function montar(ui: ReactNode, rotas: Record<string, unknown>) {
  const fetch = vi.fn(async (url: string, opcoes?: RequestInit) => {
    const caminho = String(url).replace(/^.*\/v1/, '').split('?')[0]
    const chave = `${opcoes?.method ?? 'GET'} ${caminho}`
    if (caminho === '/auth/eu') return json(200, { data: encarregado })
    if (!(chave in rotas)) throw new Error(`Pedido inesperado: ${chave}`)
    const r = rotas[chave]
    return Array.isArray(r) && typeof r[0] === 'number' ? json(r[0], r[1]) : json(200, r)
  })
  vi.stubGlobal('fetch', fetch)
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  queryClient.setQueryData(CHAVE_EU, encarregado)
  render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <MemoryRouter>{ui}</MemoryRouter>
      </AuthProvider>
    </QueryClientProvider>,
  )
  return fetch
}

describe('acompanhamento pela família', () => {
  beforeEach(() => localStorage.setItem('twendenawa.token', '1|t'))
  afterEach(() => {
    vi.unstubAllGlobals()
    localStorage.clear()
  })

  it('sem viagem aberta explica que aparece quando o motorista a abrir', async () => {
    montar(<AcompanharViagem alvo={alvo} />, { 'GET /encarregado/estudantes/7/viagem-actual': { data: null } })
    expect(await screen.findByText('Não há nenhuma viagem a decorrer agora.')).toBeInTheDocument()
  })

  it('mostra a viagem com a situação do estudante e a sua paragem', async () => {
    montar(<AcompanharViagem alvo={alvo} />, {
      'GET /encarregado/estudantes/7/viagem-actual': {
        data: { id: 3, tipo: 'ida', dia: '2026-12-04', estado: 'em_curso', iniciada_em: null, terminada_em: null, rota: { id: 1, nome: 'Rota Alvalade' } },
        minha_situacao: 'a_bordo',
        minha_paragem_id: 2,
        paragens: [{ id: 2, ordem: 1, nome: 'Largo', latitude: -8.8, longitude: 13.2 }],
        ultima_posicao: null,
        trajecto: { pontos: [], distancia_km: 0, total_pontos: 0 },
        canal: 'private-viagem.3',
      },
    })
    expect(await screen.findByText('A bordo')).toBeInTheDocument()
    expect(screen.getByText('Paragem 1. Largo')).toBeInTheDocument()
    expect(screen.getByTestId('mapa')).toBeInTheDocument()
  })

  it('avisa uma ausência e mostra o 409 de aviso repetido', async () => {
    const fetch = montar(<AusenciasDoEstudante alvo={alvo} />, {
      'GET /encarregado/estudantes/7/ausencias': { data: [] },
      'POST /encarregado/estudantes/7/ausencias': [409, { message: 'Já existe este aviso de ausência.' }],
    })

    await userEvent.click(await screen.findByRole('button', { name: /Avisar que falta/ }))
    const dialogo = await screen.findByRole('dialog')
    await userEvent.type(within(dialogo).getByLabelText('Motivo (opcional)'), 'Consulta')
    await userEvent.click(within(dialogo).getByRole('button', { name: 'Avisar' }))

    expect(await within(dialogo).findByText('Já existe este aviso de ausência.')).toBeInTheDocument()
    const post = fetch.mock.calls.find(([, o]) => o?.method === 'POST')!
    expect(JSON.parse(String(post[1]!.body))).toMatchObject({ tipo: 'dia_todo', motivo: 'Consulta' })
  })

  it('o encarregado regista um filho sem conta', async () => {
    const fetch = montar(<Estudantes />, {
      'GET /encarregado/estudantes': { data: [] },
      'POST /encarregado/estudantes': [201, { data: { ligacao_id: 1, utilizador: { nome: 'Tomás', username: 'tomas.p' } } }],
    })

    await userEvent.click(await screen.findByRole('button', { name: /Registar estudante sem conta/ }))
    const dialogo = await screen.findByRole('dialog')
    await userEvent.type(within(dialogo).getByLabelText('Nome completo'), 'Tomás Pequeno')
    await userEvent.type(within(dialogo).getByLabelText('Data de nascimento'), '2016-03-01')
    await userEvent.click(within(dialogo).getByRole('button', { name: 'Registar' }))

    const post = fetch.mock.calls.find(([, o]) => o?.method === 'POST')!
    expect(JSON.parse(String(post[1]!.body))).toMatchObject({ nome: 'Tomás Pequeno', data_nascimento: '2016-03-01', endereco: null, parentesco: null })
  })
})
