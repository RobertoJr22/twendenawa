import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AuthProvider, CHAVE_EU } from '@/auth/AuthProvider'
import type { Esperado, Utilizador, Viagem } from '@/lib/tipos'
import { ViagemDeHoje } from './ViagemDeHoje'

// O Leaflet não corre no jsdom; o mapa não interessa a estes testes.
vi.mock('@/viagens/componentes', async (original) => ({ ...(await original<object>()), MapaViagem: () => null }))

const motorista = { id: 3, nome: 'Paulo', papel: 'motorista' } as Utilizador
const atribuicao = {
  id: 1,
  activa: true,
  inicio: '2026-12-01',
  fim: null,
  escola: { id: 1, nome: 'Colégio', telefone: null, foto: null },
  veiculo: { id: 1, matricula: 'LD-01-02-AA', vin: null, capacidade: 20, cor: 'Branco', ativo: true },
  rota: { id: 1, nome: 'Rota Talatona', descricao: null, ativo: true, paragens: [] },
  turno: { id: 1, nome: 'Manhã', hora_ida: '07:00', hora_regresso: '13:00', ativo: true },
}
const viagem: Viagem = {
  id: 9,
  tipo: 'ida',
  dia: '2026-12-04',
  estado: 'em_curso',
  hora_prevista: '2026-12-04T07:00:00+01:00',
  iniciada_em: '2026-12-04T06:20:00+01:00',
  terminada_em: null,
  rota: { id: 1, nome: 'Rota Talatona' },
}
const ana: Esperado = {
  estudante_id: 7,
  estudante: { id: 7, nome: 'Ana', username: 'ana', foto: null } as Esperado['estudante'],
  paragem: { id: 2, nome: 'Largo', ordem: 1 },
  aviso_ausencia: null,
  situacao: 'por_embarcar',
  embarcou_em: null,
  desembarcou_em: null,
}

const json = (status: number, corpo: unknown) => new Response(JSON.stringify(corpo), { status, headers: { 'Content-Type': 'application/json' } })

function montar(rotas: Record<string, unknown>, fetch = vi.fn()) {
  fetch.mockImplementation(async (url: string, opcoes?: RequestInit) => {
    const caminho = String(url).replace(/^.*\/v1/, '')
    const chave = `${opcoes?.method ?? 'GET'} ${caminho}`
    if (caminho === '/auth/eu') return json(200, { data: motorista })
    if (!(chave in rotas)) throw new Error(`Pedido inesperado: ${chave}`)
    return json(200, rotas[chave])
  })
  vi.stubGlobal('fetch', fetch)
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  queryClient.setQueryData(CHAVE_EU, motorista)
  render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <MemoryRouter>
          <ViagemDeHoje />
        </MemoryRouter>
      </AuthProvider>
    </QueryClientProvider>,
  )
  return fetch
}

describe('viagem de hoje do motorista', () => {
  beforeEach(() => localStorage.setItem('twendenawa.token', '1|t'))
  afterEach(() => {
    vi.unstubAllGlobals()
    localStorage.clear()
  })

  it('sem atribuição explica que a escola tem de atribuir', async () => {
    montar({ 'GET /motorista/atribuicao': { data: null }, 'GET /motorista/viagem-actual': { data: null } })
    expect(await screen.findByText('Ainda não tem uma atribuição activa.')).toBeInTheDocument()
  })

  it('abre a viagem de ida com a atribuição activa', async () => {
    const fetch = montar({
      'GET /motorista/atribuicao': { data: atribuicao },
      'GET /motorista/viagem-actual': { data: null },
      'POST /motorista/viagens': { data: { ...viagem, estado: 'preparacao', iniciada_em: null }, esperados: [ana] },
    })

    await userEvent.click(await screen.findByRole('button', { name: /Abrir viagem de ida/ }))

    expect(await screen.findByRole('button', { name: /Iniciar viagem/ })).toBeInTheDocument()
    const post = fetch.mock.calls.find(([, o]) => o?.method === 'POST')!
    expect(JSON.parse(String(post[1].body))).toEqual({ tipo: 'ida' })
  })

  it('com a viagem em curso marca o embarque de um estudante', async () => {
    const fetch = montar({
      'GET /motorista/atribuicao': { data: atribuicao },
      'GET /motorista/viagem-actual': { data: viagem, esperados: [ana] },
      'POST /motorista/viagens/9/embarques': { data: {} },
    })

    const linha = (await screen.findByText('Ana')).closest('li')!
    await userEvent.click(within(linha).getByRole('button', { name: 'Embarcar Ana' }))

    const post = fetch.mock.calls.find(([url, o]) => o?.method === 'POST' && String(url).endsWith('/embarques'))!
    expect(JSON.parse(String(post[1].body))).toEqual({ estudante_id: 7, accao: 'embarcar' })
  })

  it('pede confirmação antes de terminar e mostra quantos ainda vão a bordo', async () => {
    montar({
      'GET /motorista/atribuicao': { data: atribuicao },
      'GET /motorista/viagem-actual': { data: viagem, esperados: [{ ...ana, situacao: 'a_bordo' }] },
    })

    await userEvent.click(await screen.findByRole('button', { name: /Terminar viagem/ }))
    expect(await screen.findByText('Ainda há 1 estudante a bordo; ficam dados como entregues.')).toBeInTheDocument()
  })
})
