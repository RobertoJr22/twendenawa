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

export interface UtilizadorPublico {
  id: number
  nome: string
  username: string | null
  papel: Papel
  papel_rotulo: string
  foto: string | null
}

export interface Turno {
  id: number
  nome: string
  hora_ida: string
  hora_regresso: string
  ativo: boolean
}

export interface Rota {
  id: number
  nome: string
  descricao: string | null
  ativo: boolean
  total_paragens?: number
  paragens?: Paragem[]
}

export interface Paragem {
  id: number
  ordem: number
  nome: string
  latitude: number | null
  longitude: number | null
}

export type TipoLigacao = 'escola_motorista' | 'matricula' | 'encarregado_estudante'
export type EstadoLigacao = 'pendente' | 'aceite' | 'recusado' | 'cancelado' | 'terminado'
export type ParteLigacao = 'escola' | 'motorista' | 'estudante' | 'encarregado'
export type AccaoLigacao = 'aceitar' | 'recusar' | 'cancelar' | 'terminar'

export interface Ligacao {
  id: number
  tipo: TipoLigacao
  tipo_rotulo: string
  estado: EstadoLigacao
  solicitado_por: ParteLigacao
  minhas_partes: ParteLigacao[]
  pode: Record<AccaoLigacao, boolean>
  escola?: EscolaResumo
  motorista?: UtilizadorPublico
  estudante?: UtilizadorPublico
  encarregado?: UtilizadorPublico
  transporte?: {
    rota: { id: number; nome: string } | null
    paragem: { id: number; nome: string; ordem: number } | null
    turno: Turno | null
  }
  parentesco?: string | null
  pedido_em: string | null
  respondido_em: string | null
  terminado_em: string | null
}

export interface EstudanteACargo {
  ligacao_id: number
  parentesco: string | null
  utilizador: UtilizadorPublico
  tem_login: boolean
  matricula: {
    id: number
    escola: EscolaResumo
    rota: { id: number; nome: string } | null
    paragem: { id: number; nome: string } | null
    turno: Turno | null
  } | null
}
