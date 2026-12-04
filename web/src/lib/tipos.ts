/** Formas das respostas da API (ver api/README.md e /docs/api). */

export type Papel = 'admin' | 'gestor_escola' | 'motorista' | 'estudante' | 'encarregado'

export type Sexo = 'M' | 'F'

export interface EscolaResumo {
  id: number
  nome: string
  telefone: string | null
  foto: string | null
}

export interface Utilizador {
  id: number
  nome: string
  username: string | null
  email: string | null
  telefone: string | null
  papel: Papel
  papel_rotulo: string
  foto: string | null
  ativo: boolean
  pode_iniciar_sessao: boolean
  motorista?: Record<string, unknown> & { endereco?: string | null; carta_validade?: string | null }
  estudante?: Record<string, unknown> & { endereco?: string | null; sexo?: Sexo | null }
  encarregado?: Record<string, unknown> & { endereco?: string | null; sexo?: Sexo | null }
  escola?: EscolaResumo
  criado_em: string | null
}

export interface Recurso<T> {
  data: T
}

export interface Paginado<T> {
  data: T[]
  links: { first: string | null; last: string | null; prev: string | null; next: string | null }
  meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null }
}

export interface Sessao {
  token: string
  tipo_token: 'Bearer'
  utilizador: Utilizador
}

export type TipoNotificacao = 'ligacao' | 'embarque' | 'chegada_proxima' | 'ocorrencia'

export interface Notificacao {
  id: string
  tipo: TipoNotificacao | string
  mensagem: string | null
  dados: Record<string, unknown>
  lida: boolean
  lida_em: string | null
  criada_em: string | null
}

export type ListaNotificacoes = Paginado<Notificacao> & { meta: Paginado<Notificacao>['meta'] & { nao_lidas: number } }
