import type { EstadoLigacao, Ligacao, ParteLigacao, Papel, TipoLigacao } from '@/lib/tipos'

export const PARTES: Record<TipoLigacao, [ParteLigacao, ParteLigacao]> = {
  escola_motorista: ['escola', 'motorista'],
  matricula: ['escola', 'estudante'],
  encarregado_estudante: ['encarregado', 'estudante'],
}

export const ESTADOS: Record<EstadoLigacao, { rotulo: string; classe: string }> = {
  pendente: { rotulo: 'Pendente', classe: 'bg-amber-100 text-amber-900' },
  aceite: { rotulo: 'Activa', classe: 'bg-emerald-100 text-emerald-900' },
  recusado: { rotulo: 'Recusada', classe: 'bg-muted text-muted-foreground' },
  cancelado: { rotulo: 'Cancelada', classe: 'bg-muted text-muted-foreground' },
  terminado: { rotulo: 'Terminada', classe: 'bg-muted text-muted-foreground' },
}

export const TIPOS: Record<TipoLigacao, string> = {
  escola_motorista: 'Escola e motorista',
  matricula: 'Matrícula',
  encarregado_estudante: 'Encarregado e estudante',
}

export interface Lado {
  parte: ParteLigacao
  nome: string
  detalhe: string
}

function lado(ligacao: Ligacao, parte: ParteLigacao): Lado {
  if (parte === 'escola') return { parte, nome: ligacao.escola?.nome ?? 'Escola', detalhe: 'Escola' }
  const u = ligacao[parte]
  return {
    parte,
    nome: u?.nome ?? '—',
    detalhe: [u?.username && `@${u.username}`, u?.papel_rotulo].filter(Boolean).join(' · '),
  }
}

/** O outro lado da ligação, visto por quem está a ver. */
export function outroLado(ligacao: Ligacao): Lado {
  const [a, b] = PARTES[ligacao.tipo]
  const outra = ligacao.minhas_partes.includes(a) ? b : ligacao.minhas_partes.includes(b) ? a : b
  return lado(ligacao, outra)
}

/**
 * Quando o utilizador fala por outra pessoa (encarregado numa matrícula do estudante),
 * diz por quem; caso contrário null.
 */
export function emNomeDe(ligacao: Ligacao, papel: Papel): Lado | null {
  if (ligacao.tipo === 'matricula' && papel === 'encarregado' && ligacao.minhas_partes.includes('estudante')) {
    return lado(ligacao, 'estudante')
  }
  return null
}

export function fuiEuQuePedi(ligacao: Ligacao): boolean {
  return ligacao.minhas_partes.includes(ligacao.solicitado_por)
}

/** Que pedidos cada papel pode fazer, e o que tem de indicar (ver PedirLigacao na API). */
export type Alvo = 'utilizador' | 'escola'

export interface OpcaoPedido {
  tipo: TipoLigacao
  rotulo: string
  descricao: string
  alvo: Alvo
  /** Papel a procurar quando o alvo é um utilizador. */
  papelAlvo?: 'motorista' | 'estudante' | 'encarregado'
  comParentesco?: boolean
  comTransporte?: boolean
  /** O encarregado escolhe qual dos estudantes a cargo. */
  comEstudanteACargo?: boolean
}

export const PEDIDOS_POR_PAPEL: Partial<Record<Papel, OpcaoPedido[]>> = {
  gestor_escola: [
    { tipo: 'escola_motorista', rotulo: 'Convidar motorista', descricao: 'O motorista passa a conduzir para a escola.', alvo: 'utilizador', papelAlvo: 'motorista' },
    { tipo: 'matricula', rotulo: 'Matricular estudante', descricao: 'O estudante passa a usar o transporte da escola.', alvo: 'utilizador', papelAlvo: 'estudante', comTransporte: true },
  ],
  motorista: [{ tipo: 'escola_motorista', rotulo: 'Ligar-me a uma escola', descricao: 'A escola recebe o seu pedido.', alvo: 'escola' }],
  estudante: [
    { tipo: 'matricula', rotulo: 'Pedir matrícula numa escola', descricao: 'A escola decide a rota e o turno.', alvo: 'escola' },
    { tipo: 'encarregado_estudante', rotulo: 'Ligar ao meu encarregado', descricao: 'O encarregado acompanha as suas viagens.', alvo: 'utilizador', papelAlvo: 'encarregado', comParentesco: true },
  ],
  encarregado: [
    { tipo: 'encarregado_estudante', rotulo: 'Ligar a um estudante', descricao: 'Para estudantes que já têm conta.', alvo: 'utilizador', papelAlvo: 'estudante', comParentesco: true },
    { tipo: 'matricula', rotulo: 'Pedir matrícula numa escola', descricao: 'Para um estudante a seu cargo.', alvo: 'escola', comEstudanteACargo: true },
  ],
}
