import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { api, ApiError, EVENTO_SESSAO_TERMINADA, token } from './api'

function responder(status: number, corpo?: unknown) {
  return vi.fn().mockResolvedValue(
    new Response(corpo === undefined ? null : JSON.stringify(corpo), {
      status,
      headers: { 'Content-Type': 'application/json' },
    }),
  )
}

describe('cliente da API', () => {
  beforeEach(() => localStorage.clear())
  afterEach(() => vi.unstubAllGlobals())

  it('envia o token, o Accept e os parâmetros preenchidos', async () => {
    token.guardar('1|abc')
    const fetch = responder(200, { data: [] })
    vi.stubGlobal('fetch', fetch)

    await api.get('/notificacoes', { page: 2, nao_lidas: true, vazio: '', nada: undefined })

    const [url, opcoes] = fetch.mock.calls[0]
    expect(url).toBe('http://127.0.0.1:8000/api/v1/notificacoes?page=2&nao_lidas=1')
    expect(opcoes.headers).toMatchObject({ Accept: 'application/json', Authorization: 'Bearer 1|abc' })
  })

  it('transforma o 422 num ApiError com os erros de cada campo', async () => {
    vi.stubGlobal('fetch', responder(422, { message: 'O email é obrigatório.', errors: { email: ['O email é obrigatório.'] } }))

    const erro = (await api.post('/auth/registo', {}).catch((e: unknown) => e)) as ApiError

    expect(erro).toBeInstanceOf(ApiError)
    expect(erro.status).toBe(422)
    expect(erro.campo('email')).toBe('O email é obrigatório.')
  })

  it('mostra a mensagem da API nos conflitos (409)', async () => {
    vi.stubGlobal('fetch', responder(409, { message: 'A viagem não está em curso.' }))

    await expect(api.post('/motorista/viagens/1/terminar')).rejects.toThrow('A viagem não está em curso.')
  })

  it('com 401 apaga o token e avisa que a sessão terminou', async () => {
    token.guardar('1|expirado')
    vi.stubGlobal('fetch', responder(401, { message: 'Sessão terminada.' }))
    const ouvinte = vi.fn()
    window.addEventListener(EVENTO_SESSAO_TERMINADA, ouvinte)

    await api.get('/auth/eu').catch(() => {})

    expect(token.ler()).toBeNull()
    expect(ouvinte).toHaveBeenCalledOnce()
    window.removeEventListener(EVENTO_SESSAO_TERMINADA, ouvinte)
  })

  it('sem rede dá uma mensagem em português', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    await expect(api.get('/estado')).rejects.toMatchObject({ status: 0, message: expect.stringContaining('Sem ligação') })
  })

  it('aceita respostas 204 sem corpo', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(null, { status: 204 })))

    await expect(api.post('/auth/logout')).resolves.toBeUndefined()
  })
})
