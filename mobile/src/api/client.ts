/**
 * GREEN CONECTA - Cliente HTTP
 * -----------------------------------------------------------
 * Wrapper sobre fetch que:
 *  - monta a URL base (src/config/env.ts)
 *  - injeta o cabecalho Authorization: Bearer <token>
 *  - serializa/deserializa JSON
 *  - valida o envelope { success, message, data } e lanca ApiError
 *  - notifica a camada de autenticacao em respostas 401
 */
import { API_URL } from '../config/env';
import type { RespostaApi, RegistroErros } from '../types';

/** Erro de API com mensagem amigavel, status HTTP e erros de validacao. */
export class ApiError extends Error {
  status: number;
  errors?: RegistroErros;

  constructor(mensagem: string, status = 0, errors?: RegistroErros) {
    super(mensagem);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

type TipoQuery = string | number | boolean | undefined | null;

export interface OpcoesRequisicao {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  query?: Record<string, TipoQuery>;
  /** Envia o token? (padrao: true) */
  auth?: boolean;
  signal?: AbortSignal;
}

/* ------------------------------------------------------------------ */
/* Estado interno do token                                             */
/* ------------------------------------------------------------------ */

let tokenAtual: string | null = null;
let handlerNaoAutorizado: (() => void) | null = null;

/** Define/atualiza o token usado nas requisicoes autenticadas. */
export function definirToken(token: string | null): void {
  tokenAtual = token;
}

/** Retorna o token atualmente em memoria. */
export function obterToken(): string | null {
  return tokenAtual;
}

/**
 * Registra um callback acionado sempre que uma requisicao autenticada
 * responder 401 (token expirado/invalido). O AuthContext usa isso para
 * encerrar a sessao local.
 */
export function definirHandlerNaoAutorizado(fn: (() => void) | null): void {
  handlerNaoAutorizado = fn;
}

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */

function montarUrl(caminho: string, query?: Record<string, TipoQuery>): string {
  const base = caminho.startsWith('http') ? caminho : `${API_URL}${caminho}`;
  if (!query) return base;

  const partes: string[] = [];
  Object.keys(query).forEach((chave) => {
    const valor = query[chave];
    if (valor === undefined || valor === null || valor === '') return;
    partes.push(`${encodeURIComponent(chave)}=${encodeURIComponent(String(valor))}`);
  });

  if (partes.length === 0) return base;
  return `${base}${base.includes('?') ? '&' : '?'}${partes.join('&')}`;
}

/**
 * Executa uma requisicao a API e devolve o envelope completo
 * (data + meta + message). Lanca ApiError em qualquer falha.
 */
export async function apiRequest<T>(
  caminho: string,
  opcoes: OpcoesRequisicao = {}
): Promise<RespostaApi<T>> {
  const { method = 'GET', body, query, auth = true, signal } = opcoes;

  const headers: Record<string, string> = {
    Accept: 'application/json',
  };
  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }
  if (auth && tokenAtual) {
    headers['Authorization'] = `Bearer ${tokenAtual}`;
  }

  let resposta: Response;
  try {
    resposta = await fetch(montarUrl(caminho, query), {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
      signal,
    });
  } catch {
    throw new ApiError(
      'Nao foi possivel conectar ao servidor. Verifique sua conexao e a URL da API.',
      0
    );
  }

  let json: RespostaApi<T> | null = null;
  const texto = await resposta.text();
  if (texto) {
    try {
      json = JSON.parse(texto) as RespostaApi<T>;
    } catch {
      json = null;
    }
  }

  if (!resposta.ok) {
    if (resposta.status === 401 && auth) {
      handlerNaoAutorizado?.();
    }
    throw new ApiError(
      json?.message ?? `Erro ${resposta.status} ao processar a requisicao.`,
      resposta.status,
      json?.errors
    );
  }

  if (!json || json.success !== true) {
    throw new ApiError(
      json?.message ?? 'Resposta invalida do servidor.',
      resposta.status,
      json?.errors
    );
  }

  return json;
}

/**
 * Renovacao/validacao de sessao.
 * A API do Green Conecta nao expoe um endpoint de "refresh token",
 * portanto revalidamos o token atual consultando GET /auth/me.
 * Retorna true se o token ainda for valido.
 */
export async function renovarToken(): Promise<boolean> {
  if (!tokenAtual) return false;
  try {
    await apiRequest('/auth/me', { auth: true });
    return true;
  } catch {
    return false;
  }
}

export type { RespostaApi };
