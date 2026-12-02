/**
 * GREEN CONECTA - Notificacoes locais + verificacao em segundo plano
 * -----------------------------------------------------------
 * Abordagem SEM Firebase / SEM Expo Push:
 *  - O aplicativo registra uma tarefa periodica em segundo plano
 *    (expo-background-fetch) que consulta a API em busca de novas
 *    publicacoes, mesmo com o app fechado.
 *  - Ao encontrar publicacoes novas, dispara uma notificacao LOCAL
 *    no aparelho (expo-notifications), sem depender de servidor de push.
 *
 * Observacao: o sistema operacional impoe um intervalo minimo entre as
 * verificacoes (no Android, ~15 minutos), portanto nao ha garantia de
 * entrega instantanea.
 */
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as BackgroundFetch from 'expo-background-fetch';
import * as Notifications from 'expo-notifications';
import * as SecureStore from 'expo-secure-store';
import * as TaskManager from 'expo-task-manager';
import { AppState, Platform, type AppStateStatus } from 'react-native';
import { API_URL, CHAVE_TOKEN, CHAVE_ULTIMA_NOTICIA } from '../config/env';

/** Nome da tarefa executada em segundo plano. */
export const TAREFA_NOVIDADES = 'green-verificar-novidades';

const CANAL_PADRAO = 'publicacoes';

/** Intervalo da verificacao enquanto o app esta aberto (1o plano). */
const INTERVALO_PRIMEIRO_PLANO = 60 * 1000; // 60s

/* ------------------------------------------------------------------ */
/* Ouvintes de novidades (usados pelo feed para atualizar a tela)      */
/* ------------------------------------------------------------------ */

type OuvinteNovidades = () => void;
const ouvintesNovidades = new Set<OuvinteNovidades>();

/**
 * Registra um ouvinte chamado sempre que novas publicacoes forem
 * detectadas com o app aberto. Devolve a funcao para cancelar a
 * inscricao (usada no cleanup do useEffect).
 */
export function assinarNovidades(ouvinte: OuvinteNovidades): () => void {
  ouvintesNovidades.add(ouvinte);
  return () => {
    ouvintesNovidades.delete(ouvinte);
  };
}

function notificarOuvintes(): void {
  ouvintesNovidades.forEach((ouvinte) => {
    try {
      ouvinte();
    } catch {
      // ignorado: um ouvinte com erro nao interrompe os demais
    }
  });
}

/** Exibe a notificacao mesmo com o app aberto. */
if (Platform.OS !== 'web') {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowAlert: true,
      shouldPlaySound: true,
      shouldSetBadge: false,
    }),
  });
}

async function garantirCanalAndroid(): Promise<void> {
  if (Platform.OS !== 'android') {
    return;
  }
  await Notifications.setNotificationChannelAsync(CANAL_PADRAO, {
    name: 'Publicações',
    importance: Notifications.AndroidImportance.HIGH,
    vibrationPattern: [0, 250, 250, 250],
    lightColor: '#004626',
  });
}

/**
 * Solicita permissao de notificacao e prepara o canal Android.
 * Retorna true quando as notificacoes estao permitidas.
 */
export async function prepararNotificacoes(): Promise<boolean> {
  if (Platform.OS === 'web') {
    return false;
  }

  await garantirCanalAndroid();

  const inicial = await Notifications.getPermissionsAsync();
  let status = inicial.status;
  if (status !== 'granted') {
    status = (await Notifications.requestPermissionsAsync()).status;
  }
  return status === 'granted';
}

interface NoticiaResumo {
  id: number;
  titulo?: string | null;
}

/**
 * Consulta a API e dispara notificacoes locais para publicacoes novas.
 */
async function consultarNovidades(): Promise<void> {
  const token = await SecureStore.getItemAsync(CHAVE_TOKEN);
  if (!token) {
    return;
  }

  const resposta = await fetch(`${API_URL}/noticias?per_page=50`, {
    headers: { Authorization: `Bearer ${token}` },
  });
  if (!resposta.ok) {
    return;
  }

  const json = (await resposta.json()) as { data?: NoticiaResumo[] };
  const noticias = Array.isArray(json.data) ? json.data : [];
  if (noticias.length === 0) {
    return;
  }

  const maiorId = noticias.reduce(
    (maior, n) => Math.max(maior, Number(n.id) || 0),
    0
  );

  const salvo = await AsyncStorage.getItem(CHAVE_ULTIMA_NOTICIA);
  const ultimoId = salvo ? parseInt(salvo, 10) || 0 : 0;

  // Primeira execucao: apenas memoriza o marco atual (sem notificar).
  if (ultimoId === 0) {
    await AsyncStorage.setItem(CHAVE_ULTIMA_NOTICIA, String(maiorId));
    return;
  }

  const novas = noticias
    .filter((n) => (Number(n.id) || 0) > ultimoId)
    .sort((a, b) => (Number(a.id) || 0) - (Number(b.id) || 0));

  for (const n of novas) {
    await Notifications.scheduleNotificationAsync({
      content: {
        title: 'Green Conecta',
        body: `Nova publicação: ${n.titulo ?? ''}`,
        data: { tipo: 'noticia', noticia_id: n.id },
        sound: true,
      },
      trigger: null,
    });
  }

  // Avisa o feed (e demais telas) para atualizarem imediatamente.
  if (novas.length > 0) {
    notificarOuvintes();
  }

  if (maiorId > ultimoId) {
    await AsyncStorage.setItem(CHAVE_ULTIMA_NOTICIA, String(maiorId));
  }
}

/** Evita execucoes simultaneas (1o e 2o plano) e notificacoes duplicadas. */
let emExecucao = false;

async function verificarNovidades(): Promise<void> {
  if (emExecucao) {
    return;
  }
  emExecucao = true;
  try {
    await consultarNovidades();
  } finally {
    emExecucao = false;
  }
}

// A tarefa precisa ser definida no escopo de modulo (nivel superior).
if (Platform.OS !== 'web') {
  TaskManager.defineTask(TAREFA_NOVIDADES, async () => {
    try {
      await verificarNovidades();
      return BackgroundFetch.BackgroundFetchResult.NewData;
    } catch {
      return BackgroundFetch.BackgroundFetchResult.Failed;
    }
  });
}

/**
 * Ativa a verificacao periodica de novidades em segundo plano.
 */
export async function ativarVerificacaoBackground(): Promise<void> {
  const permitido = await prepararNotificacoes();
  if (!permitido) {
    return;
  }

  const status = await BackgroundFetch.getStatusAsync();
  if (
    status === BackgroundFetch.BackgroundFetchStatus.Restricted ||
    status === BackgroundFetch.BackgroundFetchStatus.Denied
  ) {
    return;
  }

  const registrada = await TaskManager.isTaskRegisteredAsync(TAREFA_NOVIDADES);
  if (registrada) {
    return;
  }

  await BackgroundFetch.registerTaskAsync(TAREFA_NOVIDADES, {
    minimumInterval: 15 * 60, // 15 min (minimo imposto pelo Android)
    stopOnTerminate: false,
    startOnBoot: true,
  });
}

/**
 * Desativa a verificacao periodica (ex.: ao sair da conta).
 */
export async function desativarVerificacaoBackground(): Promise<void> {
  if (Platform.OS === 'web') {
    return;
  }

  const registrada = await TaskManager.isTaskRegisteredAsync(TAREFA_NOVIDADES);
  if (registrada) {
    await BackgroundFetch.unregisterTaskAsync(TAREFA_NOVIDADES);
  }
}

/* ------------------------------------------------------------------ */
/* Verificacao em 1o plano (app aberto)                                */
/* ------------------------------------------------------------------ */

let intervaloPrimeiroPlano: ReturnType<typeof setInterval> | null = null;
let assinaturaAppState: { remove: () => void } | null = null;
let appAtivo = false;

async function verificarSeAtivo(): Promise<void> {
  if (!appAtivo) {
    return;
  }
  try {
    await verificarNovidades();
  } catch {
    // ignora falhas pontuais de rede
  }
}

function aoMudarAppState(estado: AppStateStatus): void {
  appAtivo = estado === 'active';
  if (appAtivo) {
    void verificarSeAtivo();
  }
}

/**
 * Ativa a verificacao periodica de novidades enquanto o app esta aberto.
 * Complementa a verificacao de 2o plano (quase instantanea com o app aberto).
 */
export async function iniciarVerificacaoPrimeiroPlano(): Promise<void> {
  const permitido = await prepararNotificacoes();
  if (!permitido) {
    return;
  }

  appAtivo = AppState.currentState === 'active';

  if (assinaturaAppState === null) {
    assinaturaAppState = AppState.addEventListener('change', aoMudarAppState);
  }

  if (intervaloPrimeiroPlano === null) {
    intervaloPrimeiroPlano = setInterval(() => {
      void verificarSeAtivo();
    }, INTERVALO_PRIMEIRO_PLANO);
  }

  void verificarSeAtivo();
}

/**
 * Desativa a verificacao em 1o plano (ex.: ao sair da conta ou ao fechar).
 */
export function pararVerificacaoPrimeiroPlano(): void {
  if (intervaloPrimeiroPlano !== null) {
    clearInterval(intervaloPrimeiroPlano);
    intervaloPrimeiroPlano = null;
  }
  if (assinaturaAppState !== null) {
    assinaturaAppState.remove();
    assinaturaAppState = null;
  }
  appAtivo = false;
}
