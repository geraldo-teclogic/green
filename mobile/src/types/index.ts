/**
 * GREEN CONECTA - Tipos da API
 * -----------------------------------------------------------
 * Todas as respostas seguem o formato:
 *   sucesso: { success: true, message, data, meta? }
 *   erro:    { success: false, message, errors? }
 */

export interface MetaPaginacao {
  page: number;
  per_page: number;
  total: number;
  total_pages: number;
  /** Retornado por GET /notificacoes */
  nao_lidas?: number;
}

export interface RespostaApi<T> {
  success: boolean;
  message: string;
  data: T;
  meta?: MetaPaginacao;
  errors?: RegistroErros;
}

export type RegistroErros = Record<string, string>;

/* ------------------------------------------------------------------ */
/* Funcionario / Auth                                                  */
/* ------------------------------------------------------------------ */

export interface Funcionario {
  id: number;
  nome: string | null;
  matricula: string | null;
  data_nascimento: string | null;
  avatar: string | null;
}

export interface Estatisticas {
  curtidas: number;
  comentarios: number;
  notificacoes_nao_lidas?: number;
}

export interface PerfilData {
  funcionario: Funcionario;
  estatisticas: Estatisticas;
}

export interface LoginResultado {
  token: string;
  expira_em: string;
  funcionario: Funcionario;
}

export interface DadosLogin {
  matricula: string;
  dispositivo?: string;
  plataforma?: string;
}

/* ------------------------------------------------------------------ */
/* Categorias                                                          */
/* ------------------------------------------------------------------ */

export interface Categoria {
  id: number;
  nome: string | null;
  slug: string | null;
  descricao?: string | null;
  icone: string | null;
  cor: string | null;
  total?: number;
}

/* ------------------------------------------------------------------ */
/* Noticias                                                            */
/* ------------------------------------------------------------------ */

export interface Autor {
  nome: string | null;
  setor: string | null;
}

export interface Midia {
  tipo: string;
  url: string;
}

export interface Noticia {
  id: number;
  titulo: string;
  resumo: string | null;
  imagem_capa: string | null;
  video_capa?: string | null;
  destaque: boolean;
  permitir_like: boolean;
  permitir_comentarios: boolean;
  data_publicacao: string | null;
  data_formatada: string | null;
  categoria: Categoria;
  autor: Autor;
  total_likes: number;
  total_comentarios: number;
  curtido: boolean;
  visualizacoes: number;
  total_midias: number;
  /** Presente apenas em GET /noticias/{id} */
  conteudo?: string | null;
  /** Presente apenas em GET /noticias/{id} */
  midias?: Midia[];
}

export interface FiltroNoticias {
  page?: number;
  per_page?: number;
  categoria_id?: number;
  categoria?: string;
  destaque?: 1;
  busca?: string;
}

export interface ResultadoLike {
  curtido: boolean;
  total_likes: number;
}

/* ------------------------------------------------------------------ */
/* Comentarios                                                         */
/* ------------------------------------------------------------------ */

export interface Comentario {
  id: number;
  comentario: string;
  created_at: string | null;
  data_formatada: string | null;
  meu: boolean;
  funcionario: {
    id: number;
    nome: string | null;
    avatar: string | null;
  };
}

/* ------------------------------------------------------------------ */
/* Aniversarios                                                        */
/* ------------------------------------------------------------------ */

export interface Aniversariante {
  id: number;
  nome: string;
  matricula: string | null;
  data_nascimento: string | null;
  dia: number | null;
  mes: number | null;
  idade: number | null;
  avatar: string | null;
  aniversariante_hoje: boolean;
}

export interface VerificacaoAniversario {
  aniversariante: boolean;
  ja_exibido: boolean;
  ano: number;
  data_hoje: string;
  funcionario: Funcionario;
}

export interface RegistroExibicao {
  registrado: boolean;
  ano: number;
}

/* ------------------------------------------------------------------ */
/* Notificacoes                                                        */
/* ------------------------------------------------------------------ */

export interface Notificacao {
  id: number;
  noticia_id: number | null;
  titulo: string | null;
  mensagem: string | null;
  tipo: string | null;
  lida: boolean;
  created_at: string | null;
  data_formatada: string | null;
}

/* ------------------------------------------------------------------ */
/* Enquetes                                                            */
/* ------------------------------------------------------------------ */

export interface EnqueteOpcao {
  id: number;
  texto: string;
  ordem: number;
  /** Presente apenas quando os resultados estao disponiveis. */
  votos: number | null;
  /** Percentual sobre o total de votos (0-100). */
  percentual: number | null;
}

export interface Enquete {
  id: number;
  titulo: string;
  descricao: string | null;
  tipo: 'unica' | 'multipla';
  status: 'agendada' | 'ativa' | 'encerrada';
  data_inicio: string | null;
  data_fim: string | null;
  total_votos: number;
  votou: boolean;
  minhas_opcoes: number[];
  mostrar_resultados: boolean;
  resultados_disponiveis: boolean;
  opcoes: EnqueteOpcao[];
}

/* ------------------------------------------------------------------ */
/* Sistema                                                             */
/* ------------------------------------------------------------------ */

export interface AppConfig {
  app_nome: string;
  cores: {
    primaria: string;
    secundaria: string;
    fundo: string;
    texto: string;
    alerta: string;
  };
  mensagem_boas_vindas: string;
  permitir_cadastro: boolean;
}

export interface Ping {
  status: string;
  hora: string;
}
