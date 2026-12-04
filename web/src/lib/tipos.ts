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
  perfil: { id: number; data_nascimento: string | null; idade: number | null; sexo: Sexo | null; endereco: string | null }
  matricula: {
    id: number
    escola: EscolaResumo
    rota: { id: number; nome: string } | null
    paragem: { id: number; nome: string } | null
    turno: Turno | null
  } | null
}

export interface Escola extends EscolaResumo {
  nif: string | null
  email: string | null
  morada: string | null
  latitude: number | null
  longitude: number | null
  ativo: boolean
  localizacao?: {
    bairro: { id: number; nome: string }
    distrito: { id: number; nome: string }
    municipio: { id: number; nome: string }
  }
  gestores?: Gestor[]
  totais?: { rotas: number; veiculos: number; turnos: number }
}

export interface Gestor {
  id: number
  nome: string
  username: string | null
  email: string | null
  telefone: string | null
  ativo: boolean
  cargo: string | null
}

export interface ItemCatalogo {
  id: number
  nome: string
  municipio_id?: number
  distrito_id?: number
  marca_id?: number
}

export interface Veiculo {
  id: number
  matricula: string
  vin: string | null
  capacidade: number
  cor: string | null
  ativo: boolean
  modelo?: { id: number; nome: string; marca?: { id: number; nome: string } }
  em_servico?: boolean
}

export interface MotoristaDaEscola {
  ligacao_id: number
  ligado_desde: string | null
  motorista_id: number
  utilizador: UtilizadorPublico
  telefone: string | null
  email: string | null
  carta_numero: string | null
  carta_validade: string | null
  carta_expirada: boolean
  atribuicao: { id: number; veiculo_id: number; rota_id: number; turno_id: number; inicio: string | null } | null
}

export interface Atribuicao {
  id: number
  escola?: EscolaResumo
  activa: boolean
  inicio: string | null
  fim: string | null
  motorista?: { id: number; utilizador: UtilizadorPublico }
  veiculo?: Veiculo
  rota?: Rota
  turno?: Turno
}

export interface Ocorrencia {
  id: number
  viagem_id: number
  categoria: 'atraso' | 'avaria' | 'incidente' | 'comportamento' | 'outro'
  descricao: string
  registada_em: string | null
}

export type EstadoViagem = 'preparacao' | 'em_curso' | 'concluida' | 'cancelada'

export interface Painel {
  dia: string
  viagens: Record<EstadoViagem, number>
  estudantes_transportados: number
  ausencias_avisadas: number
  ocorrencias: { total: number; ultimas: Ocorrencia[] }
  frota: { motoristas_ligados: number; atribuicoes_activas: number; veiculos_activos: number }
  atencao: { matriculas_sem_transporte: number; pedidos_pendentes: number; cartas_a_expirar_30_dias: number }
}

export type TipoViagem = 'ida' | 'regresso'
export type SituacaoEstudante = 'por_embarcar' | 'a_bordo' | 'desembarcou' | 'ausente'

export interface Viagem {
  id: number
  tipo: TipoViagem
  dia: string
  estado: EstadoViagem
  hora_prevista?: string | null
  iniciada_em: string | null
  terminada_em: string | null
  atraso_minutos?: number | null
  escola?: EscolaResumo
  motorista?: { id: number; utilizador: UtilizadorPublico }
  veiculo?: { id: number; matricula: string; cor: string | null }
  rota?: { id: number; nome: string }
  turno?: Turno
  totais?: { embarcados: number; a_bordo: number; ausentes: number; ocorrencias: number }
  embarques?: Embarque[]
  ocorrencias?: Ocorrencia[]
}

export interface Embarque {
  id: number
  estudante_id: number
  estudante?: UtilizadorPublico
  paragem?: { id: number; nome: string; ordem: number } | null
  situacao: SituacaoEstudante
  embarcou_em: string | null
  desembarcou_em: string | null
}

export interface Esperado {
  estudante_id: number
  estudante: UtilizadorPublico
  paragem: { id: number; nome: string; ordem: number } | null
  aviso_ausencia: { tipo: 'ida' | 'regresso' | 'dia_todo'; motivo: string | null } | null
  situacao: SituacaoEstudante
  embarcou_em: string | null
  desembarcou_em: string | null
}

/** GET de uma viagem com a lista de esperados (escola e motorista). */
export interface ViagemComEsperados {
  data: Viagem
  esperados: Esperado[]
}

export interface PontoTrajecto {
  latitude: number
  longitude: number
  velocidade: number | null
  registada_em: string
}

export interface Trajecto {
  pontos: PontoTrajecto[]
  distancia_km: number
  total_pontos: number
}

export type TipoAusencia = 'ida' | 'regresso' | 'dia_todo'

export interface Ausencia {
  id: number
  estudante_id: number
  dia: string
  tipo: TipoAusencia
  motivo: string | null
  criado_em: string | null
}

/** GET viagem-actual da família (estudante ou encarregado). */
export interface ViagemDaFamilia {
  data: Viagem
  minha_situacao: SituacaoEstudante
  minha_paragem_id: number | null
  paragens: Paragem[]
  ultima_posicao: { latitude: number; longitude: number; registada_em: string } | null
  trajecto: Trajecto | null
  canal: string
}

/** Uma linha do histórico do estudante: o embarque com a viagem. */
export interface EmbarqueComViagem extends Embarque {
  viagem: Viagem
}

export interface PainelEstudante {
  matricula: Ligacao | null
  encarregados: { parentesco: string | null; utilizador: UtilizadorPublico }[]
  proximas_ausencias: Ausencia[]
  notificacoes_nao_lidas: number
}
