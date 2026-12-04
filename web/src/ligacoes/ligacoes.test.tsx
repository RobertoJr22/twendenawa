import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { AuthProvider, CHAVE_EU } from '@/auth/AuthProvider'
import type { Ligacao, Utilizador } from '@/lib/tipos'
import { emNomeDe, outroLado } from './apresentacao'
import { CartaoLigacao } from './CartaoLigacao'

const escola = { id: 1, nome: 'Colégio Kinaxixi', telefone: null, foto: null }
const pessoa = (id: number, nome: string, papel: 'motorista' | 'estudante' | 'encarregado') => ({
  id,
  nome,
  username: nome.toLowerCase().split(' ')[0],
  papel,
  papel_rotulo: papel,
  foto: null,
})

function ligacao(extra: Partial<Ligacao>): Ligacao {
  return {
    id: 7,
    tipo: 'escola_motorista',
    tipo_rotulo: 'ligação escola–motorista',
    estado: 'pendente',
    solicitado_por: 'escola',
    minhas_partes: ['motorista'],
    pode: { aceitar: true, recusar: true, cancelar: false, terminar: false },
    escola,
    motorista: pessoa(3, 'Pedro Candidato', 'motorista'),
    pedido_em: new Date().toISOString(),
    respondido_em: null,
    terminado_em: null,
    ...extra,
  }
}

describe('apresentação das ligações', () => {
  it('o motorista vê a escola como outro lado; a escola vê o motorista', () => {
    expect(outroLado(ligacao({ minhas_partes: ['motorista'] })).nome).toBe('Colégio Kinaxixi')
    expect(outroLado(ligacao({ minhas_partes: ['escola'] })).nome).toBe('Pedro Candidato')
  })

  it('o encarregado vê por que estudante pede a matrícula', () => {
    const matricula = ligacao({ tipo: 'matricula', minhas_partes: ['estudante'], estudante: pessoa(9, 'Tomás Silva', 'estudante') })

    expect(outroLado(matricula).nome).toBe('Colégio Kinaxixi')
    expect(emNomeDe(matricula, 'encarregado')?.nome).toBe('Tomás Silva')
    expect(emNomeDe(matricula, 'estudante')).toBeNull()
  })
})

describe('cartão de uma ligação', () => {
  afterEach(() => vi.unstubAllGlobals())

  function montar(l: Ligacao) {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false, staleTime: Infinity } } })
    queryClient.setQueryData(CHAVE_EU, { id: 3, nome: 'Pedro', papel: 'motorista' } as Utilizador)
    render(
      <QueryClientProvider client={queryClient}>
        <AuthProvider>
          <CartaoLigacao ligacao={l} />
        </AuthProvider>
      </QueryClientProvider>,
    )
  }

  it('mostra só os botões que a API permite (campo pode)', () => {
    montar(ligacao({}))

    expect(screen.getByRole('button', { name: /Aceitar/ })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: /Recusar/ })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Cancelar pedido' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Terminar' })).not.toBeInTheDocument()
  })

  it('aceitar envia a acção para a API', async () => {
    localStorage.setItem('twendenawa.token', '1|t')
    const eu = { id: 3, nome: 'Pedro', papel: 'motorista' }
    const fetch = vi.fn(async (url: string, _opcoes?: RequestInit) => new Response(JSON.stringify({ data: url.endsWith('/auth/eu') ? eu : {} }), { status: 200 }))
    vi.stubGlobal('fetch', fetch)
    montar(ligacao({}))

    await userEvent.click(screen.getByRole('button', { name: /Aceitar/ }))

    expect(fetch.mock.calls.some(([url, o]) => String(url).endsWith('/v1/ligacoes/escola_motorista/7/aceitar') && o?.method === 'POST')).toBe(true)
  })

  it('terminar pede confirmação e avisa das atribuições', async () => {
    montar(ligacao({ estado: 'aceite', pode: { aceitar: false, recusar: false, cancelar: false, terminar: true } }))

    await userEvent.click(screen.getByRole('button', { name: 'Terminar' }))

    expect(await screen.findByText(/As atribuições do motorista nesta escola também terminam/)).toBeInTheDocument()
  })
})
