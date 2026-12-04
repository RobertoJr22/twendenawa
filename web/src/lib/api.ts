/**
 * Cliente da API Twendenawa. Envia o token Bearer, devolve o JSON e transforma
 * as respostas de erro em ApiError (com a mensagem em português vinda da API).
 */

export const API_URL = (import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000/api').replace(/\/$/, '')

const CHAVE_TOKEN = 'twendenawa.token'

export const token = {
  ler: (): string | null => localStorage.getItem(CHAVE_TOKEN),
  guardar: (valor: string) => localStorage.setItem(CHAVE_TOKEN, valor),
  apagar: () => localStorage.removeItem(CHAVE_TOKEN),
}

/** Disparado quando a API responde 401: a sessão acabou e é preciso voltar ao login. */
export const EVENTO_SESSAO_TERMINADA = 'twendenawa:sessao-terminada'

export class ApiError extends Error {
  readonly status: number
  /** Erros de validação (422): campo → mensagens. */
  readonly erros: Record<string, string[]>

  constructor(status: number, mensagem: string, erros: Record<string, string[]> = {}) {
    super(mensagem)
    this.name = 'ApiError'
    this.status = status
    this.erros = erros
  }

  /** Primeira mensagem de um campo, para mostrar junto ao input. */
  campo(nome: string): string | undefined {
    return this.erros[nome]?.[0]
  }
}

type Metodo = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
type Parametros = Record<string, string | number | boolean | null | undefined>

function montarUrl(caminho: string, parametros?: Parametros): string {
  const url = new URL(API_URL + '/v1' + caminho)
  for (const [chave, valor] of Object.entries(parametros ?? {})) {
    if (valor !== undefined && valor !== null && valor !== '') {
      url.searchParams.set(chave, typeof valor === 'boolean' ? (valor ? '1' : '0') : String(valor))
    }
  }
  return url.toString()
}

async function pedido<T>(metodo: Metodo, caminho: string, corpo?: unknown, parametros?: Parametros): Promise<T> {
  const cabecalhos: Record<string, string> = { Accept: 'application/json' }
  const actual = token.ler()
  if (actual) cabecalhos.Authorization = `Bearer ${actual}`
  if (corpo !== undefined) cabecalhos['Content-Type'] = 'application/json'

  let resposta: Response
  try {
    resposta = await fetch(montarUrl(caminho, parametros), {
      method: metodo,
      headers: cabecalhos,
      body: corpo !== undefined ? JSON.stringify(corpo) : undefined,
    })
  } catch {
    throw new ApiError(0, 'Sem ligação ao servidor. Verifique a internet e tente outra vez.')
  }

  if (resposta.status === 204) return undefined as T

  const json = await resposta.json().catch(() => ({}))

  if (!resposta.ok) {
    if (resposta.status === 401 && actual) {
      token.apagar()
      window.dispatchEvent(new Event(EVENTO_SESSAO_TERMINADA))
    }
    const mensagem =
      typeof json?.message === 'string' && json.message
        ? json.message
        : resposta.status >= 500
          ? 'Ocorreu um erro no servidor. Tente mais tarde.'
          : 'Não foi possível concluir o pedido.'
    throw new ApiError(resposta.status, mensagem, json?.errors ?? {})
  }

  return json as T
}

export const api = {
  get: <T>(caminho: string, parametros?: Parametros) => pedido<T>('GET', caminho, undefined, parametros),
  post: <T>(caminho: string, corpo?: unknown) => pedido<T>('POST', caminho, corpo ?? {}),
  put: <T>(caminho: string, corpo?: unknown) => pedido<T>('PUT', caminho, corpo ?? {}),
  patch: <T>(caminho: string, corpo?: unknown) => pedido<T>('PATCH', caminho, corpo ?? {}),
  delete: <T = void>(caminho: string) => pedido<T>('DELETE', caminho),
}

/** Mensagem a mostrar para qualquer erro (da API ou inesperado). */
export function mensagemDeErro(erro: unknown): string {
  if (erro instanceof ApiError) return erro.message
  return 'Ocorreu um erro inesperado.'
}
