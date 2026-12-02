/**
 * GREEN CONECTA - Contexto de autenticacao
 * -----------------------------------------------------------
 * - Persiste o token em armazenamento seguro (expo-secure-store)
 * - Restaura a sessao na inicializacao (GET /auth/me)
 * - Realiza login (POST /auth/login) e logout (POST /auth/logout)
 * - Encerra a sessao automaticamente em respostas 401
 */
import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import * as SecureStore from 'expo-secure-store';
import { definirHandlerNaoAutorizado, definirToken } from '../api/client';
import { authApi } from '../api/endpoints';
import {
  ativarVerificacaoBackground,
  desativarVerificacaoBackground,
  iniciarVerificacaoPrimeiroPlano,
  pararVerificacaoPrimeiroPlano,
} from '../services/notifications';
import { CHAVE_TOKEN } from '../config/env';
import type {
  DadosLogin,
  Estatisticas,
  Funcionario,
  LoginResultado,
} from '../types';

interface AuthContextData {
  /** Restauracao inicial da sessao em andamento. */
  carregando: boolean;
  usuario: Funcionario | null;
  estatisticas: Estatisticas | null;
  autenticado: boolean;
  entrar: (
    matricula: string,
    extra?: Partial<DadosLogin>
  ) => Promise<LoginResultado>;
  sair: () => Promise<void>;
  /** Recarrega dados do funcionario (GET /auth/me). */
  recarregar: () => Promise<void>;
  atualizarUsuario: (parcial: Partial<Funcionario>) => void;
  atualizarEstatisticas: (parcial: Partial<Estatisticas>) => void;
}

const AuthContext = createContext<AuthContextData>({} as AuthContextData);

async function salvarTokenSeguro(token: string | null): Promise<void> {
  try {
    if (token) {
      await SecureStore.setItemAsync(CHAVE_TOKEN, token);
    } else {
      await SecureStore.deleteItemAsync(CHAVE_TOKEN);
    }
  } catch {
    // Ambiente sem suporte a SecureStore (ex.: web). Ignora.
  }
}

async function lerTokenSeguro(): Promise<string | null> {
  try {
    return await SecureStore.getItemAsync(CHAVE_TOKEN);
  } catch {
    return null;
  }
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [carregando, setCarregando] = useState(true);
  const [usuario, setUsuario] = useState<Funcionario | null>(null);
  const [estatisticas, setEstatisticas] = useState<Estatisticas | null>(null);
  const montado = useRef(true);

  const limparSessao = useCallback(async () => {
    definirToken(null);
    await salvarTokenSeguro(null);
    if (montado.current) {
      setUsuario(null);
      setEstatisticas(null);
    }
  }, []);

  // Encerra a sessao automaticamente quando o backend responde 401.
  useEffect(() => {
    definirHandlerNaoAutorizado(() => {
      void limparSessao();
    });
    return () => definirHandlerNaoAutorizado(null);
  }, [limparSessao]);

  // Restauracao da sessao ao abrir o app.
  useEffect(() => {
    montado.current = true;

    (async () => {
      try {
        const token = await lerTokenSeguro();
        if (!token) return;

        definirToken(token);
        const dados = await authApi.me();
        if (!montado.current) return;
        setUsuario(dados.funcionario);
        setEstatisticas(dados.estatisticas);
      } catch {
        await limparSessao();
      } finally {
        if (montado.current) setCarregando(false);
      }
    })();

    return () => {
      montado.current = false;
    };
  }, [limparSessao]);

  // Ativa a verificacao de novas publicacoes (1o e 2o plano).
  useEffect(() => {
    if (!usuario) return;
    void ativarVerificacaoBackground();
    void iniciarVerificacaoPrimeiroPlano();
    return () => pararVerificacaoPrimeiroPlano();
  }, [usuario]);

  const entrar = useCallback(
    async (
      matricula: string,
      extra?: Partial<DadosLogin>
    ): Promise<LoginResultado> => {
      const resultado = await authApi.login({ matricula, ...extra });
      definirToken(resultado.token);
      await salvarTokenSeguro(resultado.token);

      if (montado.current) setUsuario(resultado.funcionario);

      // Busca estatisticas em segundo plano (nao bloqueia o login).
      authApi
        .me()
        .then((dados) => {
          if (!montado.current) return;
          setUsuario(dados.funcionario);
          setEstatisticas(dados.estatisticas);
        })
        .catch(() => undefined);

      return resultado;
    },
    []
  );

  const sair = useCallback(async () => {
    try {
      await authApi.logout();
    } catch {
      // Mesmo que a API falhe, encerramos a sessao local.
    }
    await desativarVerificacaoBackground();
    pararVerificacaoPrimeiroPlano();
    await limparSessao();
  }, [limparSessao]);

  const recarregar = useCallback(async () => {
    try {
      const dados = await authApi.me();
      if (!montado.current) return;
      setUsuario(dados.funcionario);
      setEstatisticas(dados.estatisticas);
    } catch {
      // mantem dados atuais
    }
  }, []);

  const atualizarUsuario = useCallback((parcial: Partial<Funcionario>) => {
    setUsuario((atual) => (atual ? { ...atual, ...parcial } : atual));
  }, []);

  const atualizarEstatisticas = useCallback(
    (parcial: Partial<Estatisticas>) => {
      setEstatisticas((atual) => ({ ...(atual ?? { curtidas: 0, comentarios: 0 }), ...parcial }));
    },
    []
  );

  const valor = useMemo<AuthContextData>(
    () => ({
      carregando,
      usuario,
      estatisticas,
      autenticado: usuario !== null,
      entrar,
      sair,
      recarregar,
      atualizarUsuario,
      atualizarEstatisticas,
    }),
    [
      carregando,
      usuario,
      estatisticas,
      entrar,
      sair,
      recarregar,
      atualizarUsuario,
      atualizarEstatisticas,
    ]
  );

  return <AuthContext.Provider value={valor}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextData {
  return useContext(AuthContext);
}
