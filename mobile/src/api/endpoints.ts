/**
 * GREEN CONECTA - Endpoints tipados
 * -----------------------------------------------------------
 * Cada funcao encapsula uma rota da API e devolve dados ja
 * tipados (o envelope { success, data } e desfeito aqui).
 */
import { apiRequest } from './client';
import type {
  Aniversariante,
  AppConfig,
  Categoria,
  Comentario,
  DadosLogin,
  Enquete,
  FiltroNoticias,
  Funcionario,
  LoginResultado,
  MetaPaginacao,
  Noticia,
  Notificacao,
  PerfilData,
  Ping,
  RegistroExibicao,
  ResultadoLike,
  VerificacaoAniversario,
} from '../types';

/* ------------------------------------------------------------------ */
/* Sistema                                                             */
/* ------------------------------------------------------------------ */

export const sistemaApi = {
  ping: (): Promise<Ping> =>
    apiRequest<Ping>('/ping', { auth: false }).then((r) => r.data),

  appConfig: (): Promise<AppConfig> =>
    apiRequest<AppConfig>('/app/config', { auth: false }).then((r) => r.data),
};

/* ------------------------------------------------------------------ */
/* Autenticacao                                                        */
/* ------------------------------------------------------------------ */

export const authApi = {
  login: (dados: DadosLogin): Promise<LoginResultado> =>
    apiRequest<LoginResultado>('/auth/login', {
      method: 'POST',
      body: dados,
      auth: false,
    }).then((r) => r.data),

  logout: (): Promise<null> =>
    apiRequest<null>('/auth/logout', { method: 'POST' }).then((r) => r.data),

  me: (): Promise<PerfilData> =>
    apiRequest<PerfilData>('/auth/me').then((r) => r.data),
};

/* ------------------------------------------------------------------ */
/* Categorias                                                          */
/* ------------------------------------------------------------------ */

export const categoriasApi = {
  listar: (): Promise<Categoria[]> =>
    apiRequest<Categoria[]>('/categorias').then((r) => r.data),
};

/* ------------------------------------------------------------------ */
/* Noticias                                                            */
/* ------------------------------------------------------------------ */

export interface ResultadoFeed {
  noticias: Noticia[];
  meta?: MetaPaginacao;
}

export const noticiasApi = {
  listar: async (filtros: FiltroNoticias = {}): Promise<ResultadoFeed> => {
    const resposta = await apiRequest<Noticia[]>('/noticias', {
      query: {
        page: filtros.page,
        per_page: filtros.per_page,
        categoria_id: filtros.categoria_id,
        categoria: filtros.categoria,
        destaque: filtros.destaque,
        busca: filtros.busca,
      },
    });
    return { noticias: resposta.data ?? [], meta: resposta.meta };
  },

  detalhe: (id: number): Promise<Noticia> =>
    apiRequest<Noticia>(`/noticias/${id}`).then((r) => r.data),

  curtir: (id: number): Promise<ResultadoLike> =>
    apiRequest<ResultadoLike>(`/noticias/${id}/like`, { method: 'POST' }).then(
      (r) => r.data
    ),

  descurtir: (id: number): Promise<ResultadoLike> =>
    apiRequest<ResultadoLike>(`/noticias/${id}/like`, { method: 'DELETE' }).then(
      (r) => r.data
    ),
};

/* ------------------------------------------------------------------ */
/* Comentarios                                                         */
/* ------------------------------------------------------------------ */

export const comentariosApi = {
  listar: (noticiaId: number): Promise<Comentario[]> =>
    apiRequest<Comentario[]>(`/noticias/${noticiaId}/comentarios`).then(
      (r) => r.data
    ),

  criar: (noticiaId: number, comentario: string): Promise<Comentario> =>
    apiRequest<Comentario>(`/noticias/${noticiaId}/comentarios`, {
      method: 'POST',
      body: { comentario },
    }).then((r) => r.data),

  excluir: (comentarioId: number): Promise<null> =>
    apiRequest<null>(`/comentarios/${comentarioId}`, { method: 'DELETE' }).then(
      (r) => r.data
    ),
};

/* ------------------------------------------------------------------ */
/* Aniversarios                                                        */
/* ------------------------------------------------------------------ */

export const aniversariosApi = {
  verificar: (): Promise<VerificacaoAniversario> =>
    apiRequest<VerificacaoAniversario>('/aniversarios/verificar').then(
      (r) => r.data
    ),

  registrarExibicao: (): Promise<RegistroExibicao> =>
    apiRequest<RegistroExibicao>('/aniversarios/registrar-exibicao', {
      method: 'POST',
    }).then((r) => r.data),

  hoje: (): Promise<Aniversariante[]> =>
    apiRequest<Aniversariante[]>('/aniversarios/hoje').then((r) => r.data),

  mes: (): Promise<Aniversariante[]> =>
    apiRequest<Aniversariante[]>('/aniversarios/mes').then((r) => r.data),
};

/* ------------------------------------------------------------------ */
/* Funcionario                                                         */
/* ------------------------------------------------------------------ */

export const funcionarioApi = {
  perfil: (): Promise<PerfilData> =>
    apiRequest<PerfilData>('/funcionario/perfil').then((r) => r.data),
};

/* ------------------------------------------------------------------ */
/* Notificacoes                                                        */
/* ------------------------------------------------------------------ */

export interface ResultadoNotificacoes {
  notificacoes: Notificacao[];
  naoLidas: number;
}

export const notificacoesApi = {
  listar: async (): Promise<ResultadoNotificacoes> => {
    const resposta = await apiRequest<Notificacao[]>('/notificacoes');
    const notificacoes = resposta.data ?? [];
    const naoLidas =
      resposta.meta?.nao_lidas ?? notificacoes.filter((n) => !n.lida).length;
    return { notificacoes, naoLidas };
  },

  marcarLida: (id: number): Promise<null> =>
    apiRequest<null>(`/notificacoes/${id}/lida`, { method: 'POST' }).then(
      (r) => r.data
    ),

  marcarTodas: (): Promise<null> =>
    apiRequest<null>('/notificacoes/marcar-todas', { method: 'POST' }).then(
      (r) => r.data
    ),
};

/* ------------------------------------------------------------------ */
/* Enquetes                                                            */
/* ------------------------------------------------------------------ */

export const enquetesApi = {
  listar: (): Promise<Enquete[]> =>
    apiRequest<Enquete[]>('/enquetes').then((r) => r.data ?? []),

  detalhe: (id: number): Promise<Enquete> =>
    apiRequest<Enquete>(`/enquetes/${id}`).then((r) => r.data),

  votar: (id: number, opcoes: number[]): Promise<Enquete> =>
    apiRequest<Enquete>(`/enquetes/${id}/votar`, {
      method: 'POST',
      body: { opcoes },
    }).then((r) => r.data),
};

export type { Funcionario };
